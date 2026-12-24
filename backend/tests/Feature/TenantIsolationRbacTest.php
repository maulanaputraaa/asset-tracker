<?php

namespace Tests\Feature;

use App\Events\TenantNotification;
use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Location;
use App\Models\Transfer;
use App\Models\WorkOrder;
use App\Models\DamageReport;
use App\Models\LocationHistory;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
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
        // Daftar site boleh dibaca karyawan (form transfer mobile), tulis tetap ditolak.
        $this->getJson('/api/sites')->assertOk();
        $this->postJson('/api/sites', [])->assertForbidden();

        Sanctum::actingAs($this->teknisiA);
        $this->postJson('/api/assets', [])->assertForbidden();
        $this->postJson('/api/sites', [])->assertForbidden();
    }

    public function test_transfer_dispatch_receive_moves_asset_to_destination_site(): void
    {
        $siteA1 = Site::find($this->assetA->site_id);
        $siteA2 = Site::create(['tenant_id' => $this->a->id, 'name' => 'Site Tujuan', 'code' => 'SITE-A2']);

        Sanctum::actingAs($this->adminA);

        $this->postJson('/api/transfers', [
            'asset_ids' => [$this->assetA->id],
            'from_site_id' => $siteA1->id,
            'to_site_id' => $siteA2->id,
        ])->assertCreated();

        $transfer = \App\Models\Transfer::withoutGlobalScopes()->where('asset_id', $this->assetA->id)->firstOrFail();

        // Belum Approved: dispatch ditolak
        $this->postJson("/api/transfers/{$transfer->id}/dispatch")->assertStatus(422);

        $this->patchJson("/api/transfers/{$transfer->id}", ['status' => 'Approved'])->assertOk();
        $this->postJson("/api/transfers/{$transfer->id}/dispatch")
            ->assertOk()
            ->assertJsonPath('transfer.status', 'In Transit');
        $this->assertSame('In Transit', $this->assetA->fresh()->status);

        $this->postJson("/api/transfers/{$transfer->id}/receive")
            ->assertOk()
            ->assertJsonPath('transfer.status', 'Received');

        $asset = $this->assetA->fresh();
        $this->assertSame($siteA2->id, $asset->site_id, 'Aset tidak pindah ke site tujuan');
        $this->assertSame('Available', $asset->status);

        $received = LocationHistory::withoutGlobalScopes()
            ->where('asset_id', $asset->id)->where('reason', 'Received')->first();
        $this->assertNotNull($received, 'Riwayat lokasi Received tidak tercatat');
        $this->assertSame($siteA2->id, $received->to_site_id);

        // Tenant B tidak boleh melihat/menyentuh transfer tenant A
        Sanctum::actingAs($this->adminB);
        $this->getJson("/api/transfers/{$transfer->id}")->assertNotFound();
        $this->postJson("/api/transfers/{$transfer->id}/receive")->assertNotFound();
    }

    public function test_work_order_start_and_complete_changes_asset_status(): void
    {
        Sanctum::actingAs($this->adminA);

        $wo = $this->postJson('/api/work-orders', [
            'asset_id' => $this->assetA->id, 'type' => 'Preventive', 'title' => 'Servis rutin',
        ])->assertCreated()->json();
        $id = $wo['id'];

        // Open -> start ditolak 422
        $this->postJson("/api/work-orders/{$id}/start")->assertStatus(422);

        $this->patchJson("/api/work-orders/{$id}", ['status' => 'Assigned'])->assertOk();

        // Karyawan tidak boleh start
        Sanctum::actingAs($this->karyawanA);
        $this->postJson("/api/work-orders/{$id}/start")->assertForbidden();

        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/work-orders/{$id}/start")
            ->assertOk()
            ->assertJsonPath('work_order.status', 'In Progress');
        $this->assertSame('Under Maintenance', $this->assetA->fresh()->status);

        // Complete ditolak kalau belum In Progress (sudah In Progress, uji sebaliknya via WO lain tidak perlu)
        $this->postJson("/api/work-orders/{$id}/complete", ['actual_cost' => 150000, 'actual_hours' => 2])
            ->assertOk()
            ->assertJsonPath('work_order.status', 'Completed');
        $this->assertSame('Available', $this->assetA->fresh()->status);

        // Complete ulang -> 422
        $this->postJson("/api/work-orders/{$id}/complete")->assertStatus(422);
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

    public function test_transfer_validates_origin_site_tenant_and_destination_location(): void
    {
        $siteA1 = Site::find($this->assetA->site_id);
        $siteA2 = Site::create(['tenant_id' => $this->a->id, 'name' => 'Site Tujuan', 'code' => 'SITE-A2']);
        $loc = Location::create(['tenant_id' => $this->a->id, 'site_id' => $siteA2->id, 'name' => 'Ruang Server', 'code' => 'LOC-A2']);

        Sanctum::actingAs($this->adminA);

        // from_site_id tidak cocok dengan site aset -> 422
        $this->postJson('/api/transfers', [
            'asset_ids' => [$this->assetA->id],
            'from_site_id' => $siteA2->id, 'to_site_id' => $siteA1->id,
        ])->assertStatus(422);

        // Aset tenant lain -> 422, tidak bocor jadi transfer
        $this->postJson('/api/transfers', [
            'asset_ids' => [$this->assetB->id],
            'from_site_id' => $this->assetB->site_id, 'to_site_id' => $siteA1->id,
        ])->assertStatus(422);

        // Lokasi tujuan harus milik site tujuan (validasi rule) -> 422
        $this->postJson('/api/transfers', [
            'asset_ids' => [$this->assetA->id],
            'from_site_id' => $siteA1->id, 'to_site_id' => $siteA2->id,
            'to_location_id' => Location::create(['tenant_id' => $this->a->id, 'site_id' => $siteA1->id, 'name' => 'Lokasi Site Lama', 'code' => 'LOC-A1'])->id,
        ])->assertStatus(422);

        // Jalur benar: receive tanpa body memakai to_location_id transfer
        $this->postJson('/api/transfers', [
            'asset_ids' => [$this->assetA->id],
            'from_site_id' => $siteA1->id, 'to_site_id' => $siteA2->id, 'to_location_id' => $loc->id,
        ])->assertCreated();

        $transfer = Transfer::withoutGlobalScopes()->where('asset_id', $this->assetA->id)->latest('id')->firstOrFail();
        $this->patchJson("/api/transfers/{$transfer->id}", ['status' => 'Approved'])->assertOk();
        $this->postJson("/api/transfers/{$transfer->id}/dispatch")->assertOk();
        $this->postJson("/api/transfers/{$transfer->id}/receive")->assertOk();

        $asset = $this->assetA->fresh();
        $this->assertSame($siteA2->id, $asset->site_id);
        $this->assertSame($loc->id, $asset->location_id, 'location_id aset tidak ikut pindah ke lokasi tujuan');
    }

    public function test_transfer_approved_via_approval_workflow_then_dispatched(): void
    {
        $siteA1 = Site::find($this->assetA->site_id);
        $siteA2 = Site::create(['tenant_id' => $this->a->id, 'name' => 'Site Tujuan', 'code' => 'SITE-A2']);

        Sanctum::actingAs($this->adminA);
        $this->postJson('/api/transfers', [
            'asset_ids' => [$this->assetA->id], 'from_site_id' => $siteA1->id, 'to_site_id' => $siteA2->id,
        ])->assertCreated();
        $transfer = Transfer::withoutGlobalScopes()->where('asset_id', $this->assetA->id)->firstOrFail();
        $this->assertSame('Draft', $transfer->status);

        $workflow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Transfer', 'name' => 'WF Transfer', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi']);
        $req = ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $workflow->id,
            'approvable_type' => Transfer::class, 'approvable_id' => $transfer->id,
            'requester_id' => $this->adminA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);

        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertOk();

        $this->assertSame('Approved', $transfer->fresh()->status, 'Approval tidak meng-approve transfer');
        $this->postJson("/api/transfers/{$transfer->id}/dispatch")->assertOk();
    }

    public function test_approval_workflow_admin_configuration_multilevel(): void
    {
        Sanctum::actingAs($this->teknisiA);
        $this->getJson('/api/approval-workflows')->assertForbidden();

        Sanctum::actingAs($this->adminA);
        $res = $this->postJson('/api/approval-workflows', [
            'request_type' => 'Transfer', 'name' => 'Transfer 2 tingkat', 'is_active' => true,
            'steps' => [
                ['step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi'],
                ['step_order' => 2, 'approver_type' => 'role', 'approver_value' => 'teknisi'],
            ],
        ])->assertCreated();
        $this->assertCount(2, $res->json('steps'));

        // Workflow aktif baru menggantikan yang lama untuk tipe sama.
        $res2 = $this->postJson('/api/approval-workflows', [
            'request_type' => 'Transfer', 'name' => 'Transfer 1 tingkat', 'is_active' => true,
            'steps' => [['step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi']],
        ])->assertCreated();
        $this->assertFalse(ApprovalWorkflow::find($res->json('id'))->is_active);

        $this->putJson('/api/approval-workflows/' . $res2->json('id'), [
            'request_type' => 'Transfer', 'name' => 'Transfer 3 tingkat',
            'steps' => [
                ['step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi'],
                ['step_order' => 2, 'approver_type' => 'role', 'approver_value' => 'teknisi'],
                ['step_order' => 3, 'approver_type' => 'role', 'approver_value' => 'teknisi'],
            ],
        ])->assertOk()->assertJsonCount(3, 'steps');

        $this->deleteJson('/api/approval-workflows/' . $res2->json('id'))->assertOk();
        $this->assertDatabaseMissing('approval_workflows', ['id' => $res2->json('id')]);
        $this->assertDatabaseMissing('approval_workflow_steps', ['workflow_id' => $res2->json('id')]);
    }

    public function test_asset_report_exports_pdf_and_excel(): void
    {
        Sanctum::actingAs($this->adminA);

        foreach (['pdf' => 'application/pdf', 'excel' => 'spreadsheetml'] as $fmt => $mime) {
            $queued = $this->postJson("/api/reports/assets/{$fmt}");
            $queued->assertStatus(202);
            $id = $queued->json('id');

            $status = $this->getJson("/api/reports/exports/{$id}");
            $status->assertOk()->assertJsonPath('status', 'done');

            $file = $this->get("/api/reports/exports/{$id}/download");
            $file->assertOk();
            $this->assertStringContainsString($mime, $file->headers->get('content-type'));
        }

        // Tenant lain tidak boleh melihat status/laporan milik tenant A.
        Sanctum::actingAs($this->adminB);
        $this->getJson("/api/reports/exports/{$id}")->assertNotFound();

        // Laporan biaya & work order tersedia.
        Sanctum::actingAs($this->adminA);
        $this->postJson('/api/reports/costs/pdf')->assertStatus(202);
        $this->postJson('/api/reports/workorders/excel')->assertStatus(202);
        $this->postJson('/api/reports/unknown/pdf')->assertNotFound();
    }

    public function test_work_order_and_asset_creation_open_approval_when_workflow_active(): void
    {
        $woFlow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'WorkOrder', 'name' => 'WO Flow', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $woFlow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi']);
        $assetFlow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'Asset Flow', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $assetFlow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'admin']);

        Sanctum::actingAs($this->adminA);

        $this->postJson('/api/work-orders', [
            'asset_id' => $this->assetA->id,
            'type' => 'Corrective',
            'title' => 'Servis rutin',
        ])->assertCreated()->assertJsonPath('status', 'Waiting Approval');

        $this->postJson('/api/assets', [
            'name' => 'Laptop Baru',
            'category_id' => $this->assetA->category_id,
            'site_id' => $this->assetA->site_id,
        ])->assertCreated();

        $this->assertDatabaseCount('approval_requests', 2);
    }

    public function test_approval_step_rejects_wrong_role(): void
    {
        $workflow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'WF Admin Saja', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'admin']);
        $req = ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $workflow->id,
            'approvable_type' => Asset::class, 'approvable_id' => $this->assetA->id,
            'requester_id' => $this->karyawanA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);

        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertForbidden();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertOk();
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

    public function test_approval_step_user_approver_only_allows_that_user(): void
    {
        $workflow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'WF User Tertentu', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'user', 'approver_value' => (string) $this->adminA->id]);
        $req = ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $workflow->id,
            'approvable_type' => Asset::class, 'approvable_id' => $this->assetA->id,
            'requester_id' => $this->karyawanA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);

        // Teknisi bukan approver user yang ditunjuk -> 403; adminA (user id cocok) -> 200.
        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertForbidden();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertOk();
    }

    public function test_approval_decision_broadcasts_tenant_notification(): void
    {
        Event::fake([TenantNotification::class]);

        $workflow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'WF Real-time', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi']);
        $req = ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $workflow->id,
            'approvable_type' => Asset::class, 'approvable_id' => $this->assetA->id,
            'requester_id' => $this->adminA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);

        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertOk();

        Event::assertDispatched(TenantNotification::class,
            fn (TenantNotification $e) => $e->tenantId === (int) $this->a->id && $e->title === 'Approval selesai');
    }

    public function test_approval_multistep_reject_and_request_changes(): void
    {
        $workflow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'WF 2 Step', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi']);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 2, 'approver_type' => 'role', 'approver_value' => 'teknisi']);

        $make = fn () => ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $workflow->id,
            'approvable_type' => Asset::class, 'approvable_id' => $this->assetA->id,
            'requester_id' => $this->adminA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);

        // Multi-step: approve step 1 -> tetap Pending, current_step 2; approve step 2 -> Approved
        $multi = $make();
        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$multi->id}/decide", ['action' => 'Approve'])
            ->assertOk()
            ->assertJsonPath('message', 'Step 1 approved. Next step pending.');
        $this->assertSame('Pending', $multi->fresh()->status);
        $this->assertSame(2, $multi->fresh()->current_step);

        $this->postJson("/api/approvals/{$multi->id}/decide", ['action' => 'Approve'])->assertOk();
        $this->assertSame('Approved', $multi->fresh()->status);

        // Reject
        $rejected = $make();
        $this->postJson("/api/approvals/{$rejected->id}/decide", ['action' => 'Reject', 'comment' => 'tidak perlu'])
            ->assertOk();
        $this->assertSame('Rejected', $rejected->fresh()->status);

        // RequestChanges
        $changes = $make();
        $this->postJson("/api/approvals/{$changes->id}/decide", ['action' => 'RequestChanges'])
            ->assertOk();
        $this->assertSame('Changes Requested', $changes->fresh()->status);

        // Sudah tidak Pending -> decide ditolak 422
        $this->postJson("/api/approvals/{$rejected->id}/decide", ['action' => 'Approve'])->assertStatus(422);
    }

    public function test_work_order_approved_via_approval_becomes_assigned(): void
    {
        Sanctum::actingAs($this->adminA);
        $wo = $this->postJson('/api/work-orders', [
            'asset_id' => $this->assetA->id, 'type' => 'Corrective', 'title' => 'Ganti bearing',
            'technician_id' => $this->teknisiA->id,
        ])->assertCreated()->json();
        $this->assertSame('Open', $wo['status']);

        $workflow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'WorkOrder', 'name' => 'WF WO', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi']);
        $req = ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $workflow->id,
            'approvable_type' => WorkOrder::class, 'approvable_id' => $wo['id'],
            'requester_id' => $this->adminA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);

        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertOk();

        $this->assertSame('Assigned', WorkOrder::withoutGlobalScopes()->find($wo['id'])->status);
    }

    public function test_work_order_complete_keeps_non_maintenance_asset_status_and_karyawan_cannot_create(): void
    {
        // Karyawan tidak boleh membuat work order
        Sanctum::actingAs($this->karyawanA);
        $this->postJson('/api/work-orders', [
            'asset_id' => $this->assetA->id, 'type' => 'Preventive', 'title' => 'X',
        ])->assertForbidden();

        Sanctum::actingAs($this->adminA);
        $wo = $this->postJson('/api/work-orders', [
            'asset_id' => $this->assetA->id, 'type' => 'Preventive', 'title' => 'Servis',
        ])->assertCreated()->json();
        $id = $wo['id'];
        $this->patchJson("/api/work-orders/{$id}", ['status' => 'Assigned'])->assertOk();
        $this->postJson("/api/work-orders/{$id}/start")->assertOk();

        // Simulasi aset sedang dipinjam saat WO selesai: complete tidak boleh menimpa status In Use
        $this->assetA->update(['status' => 'In Use']);
        $this->postJson("/api/work-orders/{$id}/complete")->assertOk();

        $this->assertSame('In Use', $this->assetA->fresh()->status, 'complete menimpa status aset non-maintenance');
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

    public function test_requester_cannot_approve_own_request_but_other_approver_can(): void
    {
        $workflow = ApprovalWorkflow::create([
            'tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'WF Aset', 'is_active' => true,
        ]);
        ApprovalWorkflowStep::create([
            'workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi',
        ]);
        $req = ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $workflow->id,
            'approvable_type' => Asset::class, 'approvable_id' => $this->assetA->id,
            'requester_id' => $this->adminA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);

        // FR-6A.7: pemohon tidak boleh approve request sendiri
        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve', 'comment' => 'self'])
            ->assertForbidden();
        $this->assertSame('Pending', $req->fresh()->status);
        $this->assertSame(0, ApprovalAction::where('approval_request_id', $req->id)->count());

        // Approver lain (teknisi) boleh; step terakhir -> Approved + audit log
        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve', 'comment' => 'ok'])
            ->assertOk()
            ->assertJsonPath('message', 'Fully approved. Action executed.');

        $this->assertSame('Approved', $req->fresh()->status);
        $this->assertSame(1, ApprovalAction::where('approval_request_id', $req->id)->count());
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => ApprovalRequest::class, 'subject_id' => $req->id,
            'causer_id' => $this->teknisiA->id, 'description' => 'Approval approve',
        ]);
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

    public function test_triage_creates_corrective_work_order_once_and_assigns_technician(): void
    {
        Sanctum::actingAs($this->adminA);
        $before = WorkOrder::count();

        $res = $this->patchJson("/api/damage-reports/{$this->reportA->id}", [
            'status' => 'Triage', 'technician_id' => $this->teknisiA->id,
        ])->assertOk();

        $res->assertJsonPath('status', 'Triage')
            ->assertJsonPath('work_order.type', 'Corrective')
            ->assertJsonPath('work_order.status', 'Assigned')
            ->assertJsonPath('work_order.technician_id', $this->teknisiA->id)
            ->assertJsonPath('work_order.asset_id', $this->assetA->id);
        $this->assertSame($before + 1, WorkOrder::count());

        // Triage ulang tidak buat WO dobel
        $this->patchJson("/api/damage-reports/{$this->reportA->id}", ['status' => 'Triage'])->assertOk();
        $this->assertSame($before + 1, WorkOrder::count());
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

    public function test_transfer_create_auto_submits_approval_when_workflow_active(): void
    {
        $siteA1 = Site::find($this->assetA->site_id);
        $siteA2 = Site::create(['tenant_id' => $this->a->id, 'name' => 'Site Tujuan', 'code' => 'SITE-A2']);
        $payload = ['asset_ids' => [$this->assetA->id], 'from_site_id' => $siteA1->id, 'to_site_id' => $siteA2->id];

        Sanctum::actingAs($this->karyawanA);
        // tanpa workflow / hanya workflow nonaktif atau milik tenant lain -> tidak ada ApprovalRequest
        $this->postJson('/api/transfers', $payload)->assertCreated();
        $this->getJson('/api/transfers')->assertJsonPath('data.0.requires_approval', false);
        ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'transfer', 'name' => 'WF Off', 'is_active' => false]);
        ApprovalWorkflow::create(['tenant_id' => $this->b->id, 'request_type' => 'transfer', 'name' => 'WF B', 'is_active' => true]);
        $this->postJson('/api/transfers', $payload)->assertCreated();
        $this->assertSame(0, ApprovalRequest::withoutGlobalScopes()->count());

        $wf = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'transfer', 'name' => 'WF On', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $wf->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'teknisi']);
        $this->postJson('/api/transfers', $payload)->assertCreated();

        $req = ApprovalRequest::withoutGlobalScopes()->sole();
        $transfer = Transfer::withoutGlobalScopes()->findOrFail($req->approvable_id);
        $this->assertSame($wf->id, $req->workflow_id);
        $this->assertSame($this->karyawanA->id, $req->requester_id);
        $this->assertSame('Pending', $req->status);
        $this->assertSame(1, $req->current_step);
        $this->assertSame('Draft', $transfer->status);

        // teknisi approve -> transfer Approved; reject -> tetap Draft
        ApprovalRequest::create([
            'tenant_id' => $this->a->id, 'workflow_id' => $wf->id,
            'approvable_type' => Transfer::class, 'approvable_id' => $transfer->id,
            'requester_id' => $this->karyawanA->id, 'current_step' => 1, 'status' => 'Pending',
        ]);
        $second = ApprovalRequest::withoutGlobalScopes()->latest('id')->firstOrFail();

        Sanctum::actingAs($this->teknisiA);
        $this->getJson('/api/approvals/pending')->assertOk()->assertJsonCount(2);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertOk();
        $this->assertSame('Approved', $transfer->fresh()->status);

        $this->postJson("/api/approvals/{$second->id}/decide", ['action' => 'Reject'])->assertOk();
        $this->assertSame('Rejected', $second->fresh()->status);
        $this->assertSame('Approved', $transfer->fresh()->status);

        // Patch langsung Draft -> Approved ditolak selama workflow aktif
        $third = Transfer::create([
            'tenant_id' => $this->a->id, 'asset_id' => $this->assetA->id,
            'from_site_id' => $siteA1->id, 'to_site_id' => $siteA2->id,
            'requested_by' => $this->karyawanA->id, 'status' => 'Draft',
        ]);
        $this->patchJson("/api/transfers/{$third->id}", ['status' => 'Approved'])
            ->assertStatus(422)->assertJsonPath('message', 'Transfer requires approval workflow.');
        $this->assertSame('Draft', $third->fresh()->status);
        $this->getJson('/api/transfers')->assertJsonPath('data.0.requires_approval', true);
        $this->patchJson("/api/transfers/{$third->id}", ['status' => 'Cancelled'])->assertOk();
    }
}
