<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\WorkOrder;
use Laravel\Sanctum\Sanctum;

class WorkOrderTest extends AetsTestCase
{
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
}
