<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Transfer;
use App\Models\LocationHistory;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransferController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Transfer::with(['asset', 'fromSite', 'toSite', 'requester'])
            ->when($request->status, fn($q) => $q->where('status', $request->status));

        $page = $query->latest()->paginate($request->input('per_page', 15));
        // UI menyembunyikan tombol Setujui bila approval workflow transfer aktif.
        $requiresApproval = ApprovalWorkflow::whereRaw('LOWER(request_type) = ?', ['transfer'])
            ->where('is_active', true)->exists();
        $page->getCollection()->each(fn($t) => $t->setAttribute('requires_approval', $requiresApproval));

        return response()->json($page);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'asset_ids' => 'required|array|min:1',
            'asset_ids.*' => 'exists:assets,id',
            'from_site_id' => 'required|exists:sites,id',
            'to_site_id' => 'required|exists:sites,id',
            'to_location_id' => [
                'nullable',
                Rule::exists('locations', 'id')->where('site_id', $request->input('to_site_id')),
            ],
            'reason' => 'nullable|string',
            'planned_date' => 'nullable|date',
        ]);

        // Aset harus milik tenant pemohon dan benar-benar berada di site asal
        $assets = Asset::whereIn('id', $request->asset_ids)->get()->keyBy('id');
        foreach (array_unique($request->asset_ids) as $assetId) {
            if (! isset($assets[$assetId]) || (int) $assets[$assetId]->site_id !== (int) $request->from_site_id) {
                return response()->json(['message' => 'Asset not found at origin site.'], 422);
            }
        }

        $workflow = ApprovalWorkflow::whereRaw('LOWER(request_type) = ?', ['transfer'])
            ->where('is_active', true)
            ->first();

        DB::beginTransaction();
        try {
            foreach ($request->asset_ids as $assetId) {
                $transfer = Transfer::create([
                    'asset_id' => $assetId,
                    'from_site_id' => $request->from_site_id,
                    'to_site_id' => $request->to_site_id,
                    'to_location_id' => $request->to_location_id,
                    'requested_by' => $request->user()->id,
                    'reason' => $request->reason,
                    'planned_date' => $request->planned_date,
                    'status' => 'Draft',
                ]);

                // Nomor surat jalan unik; id dipakai agar tidak bentrok antar tenant.
                $transfer->update([
                    'transfer_number' => 'TRF-' . now()->format('Ymd') . '-' . str_pad((string) $transfer->id, 5, '0', STR_PAD_LEFT),
                ]);

                // Transfer yang butuh persetujuan: approval menentukan status Approved; reject membiarkan Draft.
                if ($workflow) {
                    ApprovalRequest::create([
                        'tenant_id' => $request->user()->tenant_id,
                        'workflow_id' => $workflow->id,
                        'approvable_type' => Transfer::class,
                        'approvable_id' => $transfer->id,
                        'requester_id' => $request->user()->id,
                        'current_step' => 1,
                        'status' => 'Pending',
                    ]);
                }
            }

            DB::commit();

            if ($workflow) {
                broadcast(new \App\Events\TenantNotification((int) $request->user()->tenant_id, 'Transfer baru',
                    count($request->asset_ids) . ' aset menunggu persetujuan transfer.'));
            }

            return response()->json(['message' => 'Transfers created.'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(Transfer $transfer): JsonResponse
    {
        return response()->json($transfer->load(['asset', 'fromSite', 'toSite', 'toLocation', 'requester', 'items']));
    }

    public function update(Request $request, Transfer $transfer): JsonResponse
    {
        $request->validate([
            'status' => 'sometimes|in:Pending,Approved,Rejected,In Transit,Received,Cancelled',
            'reason' => 'nullable|string',
        ]);

        if (in_array($transfer->status, ['In Transit', 'Received'])) {
            return response()->json(['message' => 'Cannot modify transfer after dispatch.'], 422);
        }

        // Bila workflow transfer aktif, status Approved hanya boleh lewat approval.
        if ($request->input('status') === 'Approved'
            && ApprovalWorkflow::whereRaw('LOWER(request_type) = ?', ['transfer'])->where('is_active', true)->exists()) {
            return response()->json(['message' => 'Transfer requires approval workflow.'], 422);
        }

        $transfer->update($request->only(['status', 'reason']));

        return response()->json($transfer);
    }

    public function destroy(Transfer $transfer): JsonResponse
    {
        $transfer->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    public function dispatch(Transfer $transfer, Request $request): JsonResponse
    {
        if ($transfer->status !== 'Approved') {
            return response()->json(['message' => 'Transfer must be Approved before dispatch.'], 422);
        }

        $transfer->update([
            'status' => 'In Transit',
            'dispatched_at' => now(),
        ]);

        $transfer->asset?->update(['status' => 'In Transit']);

        LocationHistory::create([
            'asset_id'       => $transfer->asset_id,
            'from_site_id'   => $transfer->from_site_id,
            'to_site_id'     => $transfer->to_site_id,
            'changed_at'     => now(),
            'changed_by'     => $request->user()?->id,
            'reason'         => 'Dispatched',
        ]);

        return response()->json(['message' => 'Dispatched.', 'transfer' => $transfer->fresh()]);
    }

    public function receive(Transfer $transfer, Request $request): JsonResponse
    {
        if ($transfer->status !== 'In Transit') {
            return response()->json(['message' => 'Transfer must be In Transit before receive.'], 422);
        }

        $request->validate([
            'to_location_id' => [
                'nullable',
                Rule::exists('locations', 'id')->where('site_id', $transfer->to_site_id),
            ],
        ]);

        $asset = $transfer->asset;

        if (! $asset) {
            return response()->json(['message' => 'Discrepancy: asset is not attached to this transfer.'], 422);
        }

        $fromSiteId     = $asset->site_id;
        $fromLocationId = $asset->location_id;

        $transfer->update([
            'status' => 'Received',
            'received_at' => now(),
            'to_location_id' => $request->input('to_location_id', $transfer->to_location_id),
        ]);

        $asset->update([
            'site_id' => $transfer->to_site_id,
            'location_id' => $transfer->to_location_id,
            'status' => 'Available',
        ]);

        LocationHistory::create([
            'asset_id'         => $asset->id,
            'from_site_id'     => $fromSiteId,
            'to_site_id'       => $transfer->to_site_id,
            'from_location_id' => $fromLocationId,
            'to_location_id'   => $transfer->to_location_id,
            'changed_at'       => now(),
            'changed_by'       => $request->user()?->id,
            'reason'           => 'Received',
        ]);

        return response()->json(['message' => 'Received.', 'transfer' => $transfer->fresh()]);
    }
}