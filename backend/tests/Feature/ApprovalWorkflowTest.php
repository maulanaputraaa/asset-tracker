<?php

namespace Tests\Feature;

use App\Events\TenantNotification;
use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Asset;
use App\Models\Transfer;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

class ApprovalWorkflowTest extends AetsTestCase
{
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
        $req = $this->pendingApproval($workflow, Asset::class, $this->assetA->id, $this->karyawanA);

        Sanctum::actingAs($this->teknisiA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertForbidden();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/approvals/{$req->id}/decide", ['action' => 'Approve'])->assertOk();
    }

    public function test_approval_step_user_approver_only_allows_that_user(): void
    {
        $workflow = ApprovalWorkflow::create(['tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'WF User Tertentu', 'is_active' => true]);
        ApprovalWorkflowStep::create(['workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'user', 'approver_value' => (string) $this->adminA->id]);
        $req = $this->pendingApproval($workflow, Asset::class, $this->assetA->id, $this->karyawanA);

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
}
