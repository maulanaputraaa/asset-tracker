<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Location;
use App\Models\LocationHistory;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\Transfer;
use Laravel\Sanctum\Sanctum;

class TransferFlowTest extends AetsTestCase
{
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
