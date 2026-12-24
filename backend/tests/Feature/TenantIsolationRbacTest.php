<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Site;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

class TenantIsolationRbacTest extends AetsTestCase
{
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
        // Daftar site boleh dibaca karyawan (form transfer mobile), tulis tetap ditolak.
        $this->getJson('/api/sites')->assertOk();
        $this->postJson('/api/sites', [])->assertForbidden();

        Sanctum::actingAs($this->teknisiA);
        $this->postJson('/api/assets', [])->assertForbidden();
        $this->postJson('/api/sites', [])->assertForbidden();
    }

    public function test_dashboard_numbers_match_database_for_logged_in_tenant(): void
    {
        // Data tambahan tenant A (2 In Use, 2 Under Maintenance; assetA Available) -> total 5
        foreach (['In Use', 'In Use', 'Under Maintenance', 'Under Maintenance'] as $i => $status) {
            $this->asset($this->a, "AST-AX$i")->update(['status' => $status]);
        }
        // Noise tenant B dengan status yang sama, tidak boleh ikut terhitung
        $this->asset($this->b, 'AST-BX1')->update(['status' => 'In Use']);
        $this->asset($this->b, 'AST-BX2')->update(['status' => 'Under Maintenance']);

        $wfA = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'WF A', 'is_active' => true]);
        $wfB = ApprovalWorkflow::create(['tenant_id' => $this->b->id, 'request_type' => 'Asset', 'name' => 'WF B', 'is_active' => true]);
        ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $wfA->id,
            'approvable_type' => Asset::class, 'approvable_id' => $this->assetA->id,
            'requester_id' => $this->karyawanA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);
        foreach ([1, 2] as $n) {
            ApprovalRequest::create([
                'tenant_id' => $this->b->id, 'workflow_id' => $wfB->id,
                'approvable_type' => Asset::class, 'approvable_id' => $this->assetB->id,
                'requester_id' => $this->adminB->id, 'current_step' => 1, 'status' => 'Pending',
            ]);
        }

        Sanctum::actingAs($this->adminA);

        // Angka yang dipakai dashboard web: GET /assets (total per status) + GET /approvals/pending
        $total = $this->getJson('/api/assets?per_page=1')->assertOk()->json('total');
        $inUse = $this->getJson('/api/assets?status=In Use&per_page=1')->assertOk()->json('total');
        $maint = $this->getJson('/api/assets?status=Under Maintenance&per_page=1')->assertOk()->json('total');
        $pending = count($this->getJson('/api/approvals/pending')->assertOk()->json());

        $this->assertSame(Asset::withoutTenantScope()->where('tenant_id', $this->a->id)->count(), $total);
        $this->assertSame(2, $inUse);
        $this->assertSame(2, $maint);
        $this->assertSame(1, $pending);
    }

    public function test_security_headers_and_login_rate_limit(): void
    {
        $this->getJson('/api/me')
            ->assertUnauthorized()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // 6 percobaan login gagal untuk email+IP sama dalam 1 menit -> 429.
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'salah'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'salah'])->assertStatus(429);
        // Email lain dari IP yang sama tetap boleh mencoba (tidak saling mengunci di belakang NAT).
        $this->postJson('/api/login', ['email' => 'other@example.com', 'password' => 'salah'])->assertUnauthorized();
    }

    public function test_login_rate_limit_per_ip_blocks_email_spray(): void
    {
        // 30 email berbeda dari satu IP → percobaan ke-31 kena 429 walau email masih baru.
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/login', ['email' => "spray{$i}@example.com", 'password' => 'salah'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'fresh@example.com', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_health_endpoint_reports_app_database_queue_reverb(): void
    {
        // Reverb disimulasikan dengan socket lokal di port acak.
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($server, false);
        $port = (int) substr($address, strrpos($address, ':') + 1);
        config(['broadcasting.connections.reverb.options.port' => $port]);

        // Worker queue belum memberi heartbeat → degraded.
        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJson(['status' => 'degraded', 'checks' => ['app' => true, 'database' => true, 'queue' => false, 'reverb' => true]]);

        Cache::put('queue:heartbeat', time(), 120);
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'checks' => ['app' => true, 'database' => true, 'queue' => true, 'reverb' => true]]);

        fclose($server);
    }

    public function test_qr_resolve_rejects_bad_signature_and_cross_tenant_payload(): void
    {
        Sanctum::actingAs($this->adminA);

        $qr = $this->postJson("/api/assets/{$this->assetA->id}/qr-generate")->assertOk()->json();
        $signed = $qr['signed_payload'];

        // Payload sah -> aset ketemu
        $this->postJson('/api/qr/resolve', ['payload' => $signed])
            ->assertOk()
            ->assertJsonPath('id', $this->assetA->id);

        // Signature diubah -> 422
        $tampered = preg_replace('/s=.*$/', 's=' . urlencode(base64_encode('palsu')), $signed);
        $this->postJson('/api/qr/resolve', ['payload' => $tampered])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Invalid signature.');

        // Tanpa signature -> 422
        $this->postJson('/api/qr/resolve', ['payload' => $qr['qr_payload']])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Invalid signature.');

        // Format bukan QR aset -> 422
        $this->postJson('/api/qr/resolve', ['payload' => 'https://contoh.test/bukan-qr'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Invalid QR payload.');

        // Payload sah milik tenant B -> 404 buat user tenant A (FR-4.5)
        Sanctum::actingAs($this->adminB);
        $signedB = $this->postJson("/api/assets/{$this->assetB->id}/qr-generate")->assertOk()->json('signed_payload');
        Sanctum::actingAs($this->adminA);
        $this->postJson('/api/qr/resolve', ['payload' => $signedB])->assertNotFound();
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

    public function test_resource_routes_bind_model_for_costs_categories_schedules(): void
    {
        Sanctum::actingAs($this->adminA);

        $category = AssetCategory::where('name', 'Cat AST-A1')->firstOrFail();
        $this->getJson("/api/categories/{$category->id}")->assertOk()->assertJsonPath('id', $category->id);

        $schedule = \App\Models\MaintenanceSchedule::create([
            'tenant_id' => $this->a->id, 'asset_id' => $this->assetA->id,
            'name' => 'Servis QA', 'interval_days' => 30, 'is_active' => true,
            'next_due_date' => '2026-02-01',
        ]);
        $this->getJson("/api/schedules/{$schedule->id}")->assertOk()->assertJsonPath('id', $schedule->id);

        $cost = \App\Models\CostEntry::create([
            'tenant_id' => $this->a->id, 'asset_id' => $this->assetA->id,
            'category' => 'Operational', 'amount' => 12345,
            'transaction_date' => '2026-01-01',
        ]);
        $this->deleteJson("/api/costs/{$cost->id}")->assertOk();
        $this->assertDatabaseMissing('cost_entries', ['id' => $cost->id]);
    }

    public function test_cost_analytics_isolated_and_flags_replace_ratio(): void
    {
        $assetA2 = $this->asset($this->a, 'AST-A2');
        $assetA2->update(['purchase_cost' => 1000000]);
        $cost = function (Tenant $t, Asset $asset, string $category, int $amount) {
            $e = new \App\Models\CostEntry([
                'asset_id' => $asset->id, 'category' => $category,
                'amount' => $amount, 'transaction_date' => now()->toDateString(),
            ]);
            $e->tenant_id = $t->id;
            $e->save();
        };
        $cost($this->a, $assetA2, 'Repair', 700000);
        $cost($this->a, $this->assetA, 'Acquisition', 50000);
        $cost($this->b, $this->assetB, 'Repair', 9999999);

        Sanctum::actingAs($this->adminA);
        $res = $this->getJson('/api/costs/analytics')->assertOk()->assertJsonPath('total', 750000);
        $top = collect($res->json('top_assets'))->firstWhere('asset_id', $assetA2->id);
        $this->assertSame(700000, (int) $top['maintenance_cost']);
        $this->assertEquals(70.0, $top['ratio_percent']);
        $this->assertTrue($top['replace_recommended']);
        $this->assertSame(2, count($res->json('by_category')));
        $this->assertSame(now()->format('Y-m'), $res->json('monthly.0.month'));
    }
}
