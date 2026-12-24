<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\DamageReport;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

abstract class AetsTestCase extends TestCase
{
    use RefreshDatabase;

    protected Tenant $a;
    protected Tenant $b;
    protected Asset $assetA;
    protected Asset $assetB;
    protected DamageReport $reportA;
    protected DamageReport $reportB;
    protected User $adminA;
    protected User $adminB;
    protected User $teknisiA;
    protected User $karyawanA;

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

    protected function user(Tenant $tenant, string $role, string $email): User
    {
        return User::create([
            'tenant_id' => $tenant->id, 'name' => ucfirst($role) . ' ' . $tenant->slug,
            'email' => $email, 'password' => Hash::make('password'),
            'role' => $role, 'is_active' => true,
        ]);
    }

    protected function asset(Tenant $tenant, string $code): Asset
    {
        $site = Site::create(['tenant_id' => $tenant->id, 'name' => "Site $code", 'code' => "SITE-$code"]);
        $category = AssetCategory::create(['tenant_id' => $tenant->id, 'name' => "Cat $code"]);

        return Asset::create([
            'tenant_id' => $tenant->id, 'category_id' => $category->id, 'site_id' => $site->id,
            'asset_code' => $code, 'name' => "Aset $code", 'status' => 'Available',
        ]);
    }

    protected function pendingApproval(ApprovalWorkflow $workflow, string $type, int $id, User $requester): ApprovalRequest
    {
        return ApprovalRequest::create([
            'tenant_id' => $requester->tenant_id, 'workflow_id' => $workflow->id,
            'approvable_type' => $type, 'approvable_id' => $id,
            'requester_id' => $requester->id, 'current_step' => 1, 'status' => 'Pending',
        ]);
    }
}
