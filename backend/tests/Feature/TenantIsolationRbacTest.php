<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\DamageReport;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantIsolationRbacTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $a;
    private Tenant $b;
    private Asset $assetA;
    private Asset $assetB;
    private DamageReport $reportA;
    private DamageReport $reportB;
    private User $adminA;
    private User $adminB;
    private User $teknisiA;
    private User $karyawanA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Tenant::create(['name' => 'Tenant A', 'slug' => 'tenant-a', 'status' => 'active']);
        $this->b = Tenant::create(['name' => 'Tenant B', 'slug' => 'tenant-b', 'status' => 'active']);

        $this->adminA = $this->user($this->a, 'admin', 'admin-a@test.local');
        $this->adminB = $this->user($this->b, 'admin', 'admin-b@test.local');
        $this->teknisiA = $this->user($this->a, 'teknisi', 'teknisi-a@test.local');
        $this->karyawanA = $this->user($this->a, 'karyawan', 'karyawan-a@test.local');

        $this->assetA = $this->asset($this->a, 'AST-A1');
        $this->assetB = $this->asset($this->b, 'AST-B1');

        $this->reportA = DamageReport::create([
            'tenant_id' => $this->a->id, 'asset_id' => $this->assetA->id,
            'complaint' => 'Rusak A', 'status' => 'Pending',
        ]);
        $this->reportB = DamageReport::create([
            'tenant_id' => $this->b->id, 'asset_id' => $this->assetB->id,
            'complaint' => 'Rusak B', 'status' => 'Pending',
        ]);
    }

    private function user(Tenant $tenant, string $role, string $email): User
    {
        return User::create([
            'tenant_id' => $tenant->id, 'name' => ucfirst($role) . ' ' . $tenant->slug,
            'email' => $email, 'password' => Hash::make('password'),
            'role' => $role, 'is_active' => true,
        ]);
    }

    private function asset(Tenant $tenant, string $code): Asset
    {
        $site = Site::create(['tenant_id' => $tenant->id, 'name' => "Site $code", 'code' => "SITE-$code"]);
        $category = AssetCategory::create(['tenant_id' => $tenant->id, 'name' => "Cat $code"]);

        return Asset::create([
            'tenant_id' => $tenant->id, 'category_id' => $category->id, 'site_id' => $site->id,
            'asset_code' => $code, 'name' => "Aset $code", 'status' => 'Available',
        ]);
    }

    public function test_tenant_a_cannot_read_tenant_b_assets_or_damage_reports(): void
    {
        Sanctum::actingAs($this->adminA);

        $codes = collect($this->getJson('/api/assets')->assertOk()->json('data'))->pluck('asset_code');
        $this->assertTrue($codes->contains('AST-A1'));
        $this->assertFalse($codes->contains('AST-B1'), 'Aset tenant B bocor ke daftar tenant A');

        $this->getJson("/api/assets/{$this->assetB->id}")->assertNotFound();
        $this->getJson("/api/damage-reports/{$this->reportB->id}")->assertNotFound();

        $names = collect($this->getJson('/api/sites')->assertOk()->json())->pluck('name');
        $this->assertFalse($names->contains('Site AST-B1'), 'Site tenant B bocor');

        $reports = collect($this->getJson('/api/damage-reports')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($reports->contains($this->reportA->id));
        $this->assertFalse($reports->contains($this->reportB->id));
    }

    public function test_tenant_a_cannot_modify_tenant_b_records(): void
    {
        Sanctum::actingAs($this->adminB);

        $this->patchJson("/api/damage-reports/{$this->reportA->id}", ['status' => 'Done'])->assertNotFound();
        $this->assertDatabaseHas('damage_reports', ['id' => $this->reportA->id, 'status' => 'Pending']);
    }

    public function test_guest_is_rejected(): void
    {
        $this->getJson('/api/assets')->assertUnauthorized();
        $this->getJson('/api/damage-reports')->assertUnauthorized();
    }

    public function test_master_data_and_users_are_admin_only(): void
    {
        Sanctum::actingAs($this->karyawanA);
        $this->postJson('/api/assets', [])->assertForbidden();
        $this->getJson('/api/users')->assertForbidden();

        Sanctum::actingAs($this->teknisiA);
        $this->postJson('/api/assets', [])->assertForbidden();
        $this->postJson('/api/sites', [])->assertForbidden();
    }

    public function test_audit_log_records_asset_creation_and_is_tenant_scoped(): void
    {
        Sanctum::actingAs($this->adminA);
        $created = $this->postJson('/api/assets', [
            'name' => 'Mesin Baru',
            'category_id' => $this->assetA->category_id,
            'site_id' => $this->assetA->site_id,
        ])->assertCreated();

        $logs = collect($this->getJson('/api/audit-logs')->assertOk()->json('data'));
        $this->assertTrue(
            $logs->contains(fn ($l) => ($l['causer']['id'] ?? null) === $this->adminA->id && ($l['subject_id'] ?? null) === $created->json('id')),
            'Aktivitas pembuatan aset tidak tercatat di audit log'
        );

        Sanctum::actingAs($this->adminB);
        $logsB = collect($this->getJson('/api/audit-logs')->assertOk()->json('data'));
        $this->assertFalse($logsB->contains(fn ($l) => ($l['causer']['id'] ?? null) === $this->adminA->id), 'Audit log tenant A bocor ke tenant B');
    }

    public function test_damage_report_status_update_allows_teknisi_but_not_karyawan(): void
    {
        Sanctum::actingAs($this->karyawanA);
        $this->patchJson("/api/damage-reports/{$this->reportA->id}", ['status' => 'Triage'])->assertForbidden();

        Sanctum::actingAs($this->teknisiA);
        $this->patchJson("/api/damage-reports/{$this->reportA->id}", ['status' => 'Triage'])
            ->assertOk()->assertJsonPath('status', 'Triage');
        $this->patchJson("/api/damage-reports/{$this->reportA->id}", ['status' => 'Ngawur'])
            ->assertUnprocessable();
    }
}
