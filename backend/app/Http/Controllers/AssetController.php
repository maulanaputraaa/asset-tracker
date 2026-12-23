<?php

namespace App\Http\Controllers;

use App\Events\TenantNotification;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;

class AssetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Asset::with(['category', 'vendor', 'site', 'location', 'department', 'parents', 'children'])
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->site_id, fn($q) => $q->where('site_id', $request->site_id))
            ->when($request->search, fn($q) => $q->where(fn($q2) => $q2->where('name', 'like', "%{$request->search}%")
                ->orWhere('asset_code', 'like', "%{$request->search}%")
                ->orWhere('serial_number', 'like', "%{$request->search}%")));

        return response()->json($query->latest()->paginate($request->input('per_page', 15)));
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => ['required', Rule::exists('asset_categories', 'id')->where('tenant_id', $tenantId)],
            'vendor_id' => ['nullable', Rule::exists('vendors', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('tenant_id', $tenantId)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('tenant_id', $tenantId)],
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'purchase_cost' => 'nullable|numeric|min:0',
            'purchase_date' => 'nullable|date',
            'warranty_expiry_date' => 'nullable|date',
            'salvage_value' => 'nullable|numeric|min:0',
            'specifications' => 'nullable|array',
            'documents' => 'nullable|array',
        ]);

        $asset = DB::transaction(function () use ($request, $tenantId) {
            Tenant::whereId($tenantId)->lockForUpdate()->first();
            $count = Asset::withTrashed()->where('tenant_id', $tenantId)->count() + 1;
            $code = sprintf('AST-%s-%06d', now()->format('Y'), $count);

            return Asset::create(array_merge(
                $request->only([
                    'name', 'category_id', 'vendor_id', 'site_id', 'location_id', 'department_id',
                    'brand', 'model', 'serial_number', 'purchase_cost', 'purchase_date',
                    'warranty_expiry_date', 'salvage_value', 'specifications', 'documents',
                ]),
                ['asset_code' => $code, 'status' => 'Registered']
            ));
        });

        $workflow = ApprovalWorkflow::activeFor('Asset');
        if ($workflow) {
            ApprovalRequest::openFor($asset, $workflow, $request->user());
            broadcast(new TenantNotification((int) $tenantId, 'Aset baru', $asset->asset_code . ' menunggu persetujuan.'));
        }

        return response()->json($asset->load(['category', 'site', 'location']), 201);
    }

    public function show(Asset $asset): JsonResponse
    {
        return response()->json($asset->load([
            'category', 'vendor', 'site', 'location', 'department',
            'parents', 'children', 'assignments', 'transfers',
            'workOrders', 'costEntries',
        ]));
    }

    public function update(Request $request, Asset $asset): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'category_id' => ['sometimes', Rule::exists('asset_categories', 'id')->where('tenant_id', $tenantId)],
            'vendor_id' => ['nullable', Rule::exists('vendors', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('tenant_id', $tenantId)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('tenant_id', $tenantId)],
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'purchase_cost' => 'nullable|numeric|min:0',
            'purchase_date' => 'nullable|date',
            'warranty_expiry_date' => 'nullable|date',
            'salvage_value' => 'nullable|numeric|min:0',
            'specifications' => 'nullable|array',
            'documents' => 'nullable|array',
            'status' => 'sometimes|in:Registered,Available,In Use,In Transit,Under Maintenance,Damaged,Lost,Disposed',
        ]);

        $asset->update($request->only([
            'name', 'category_id', 'vendor_id', 'site_id', 'location_id', 'department_id',
            'brand', 'model', 'serial_number', 'purchase_cost', 'purchase_date',
            'warranty_expiry_date', 'salvage_value', 'specifications', 'documents', 'status',
        ]));

        return response()->json($asset->load(['category', 'site', 'location']));
    }

    public function destroy(Asset $asset): JsonResponse
    {
        $asset->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    /**
     * POST /api/assets/{asset}/qr-generate
     * Payload QR sesuai FR-4.1: aets://asset/{tenant_slug}/{uuid}
     */
    public function generateQr(Asset $asset): JsonResponse
    {
        $payload = 'aets://asset/' . ($asset->tenant->slug ?? '') . '/' . $asset->uuid;
        $signature = base64_encode(hash_hmac('sha256', $payload, config('app.key'), true));

        return response()->json([
            'qr_payload' => $payload,
            'signature' => $signature,
            // Cetak QR dari string ini; scanner memvalidasi signature sebelum resolve aset.
            'signed_payload' => $payload . '?s=' . urlencode($signature),
            'asset_uuid' => $asset->uuid,
        ]);
    }

    public function resolveQr(Request $request): JsonResponse
    {
        $request->validate(['payload' => 'required|string']);

        if (! preg_match('#^aets://asset/([^/]+)/([0-9a-fA-F-]{36})(?:\?s=([^&]+))?$#', $request->payload, $m)) {
            return response()->json(['message' => 'Invalid QR payload.'], 422);
        }

        $base = 'aets://asset/' . $m[1] . '/' . $m[2];

        if (empty($m[3]) || ! hash_equals(
            base64_encode(hash_hmac('sha256', $base, config('app.key'), true)),
            urldecode($m[3])
        )) {
            return response()->json(['message' => 'Invalid signature.'], 422);
        }

        // FR-4.5: QR tidak boleh lintas tenant
        $asset = Asset::withoutTenantScope()
            ->where('uuid', $m[2])
            ->whereHas('tenant', fn ($q) => $q->where('slug', $m[1]))
            ->first();

        if (! $asset || $asset->tenant_id !== auth()->user()->tenant_id) {
            return response()->json(['message' => 'Asset not found.'], 404);
        }

        return response()->json($asset->only(['id', 'uuid', 'asset_code', 'name', 'status', 'site_id', 'location_id']));
    }

    // FR-3.7: check-out aset ke karyawan dengan batas waktu
    public function checkOut(Request $request, Asset $asset): JsonResponse
    {
        $request->validate([
            'due_date' => 'required|date|after:now',
        ]);

        if (! in_array($asset->status, ['Available', 'Registered'], true)) {
            return response()->json(['message' => 'Asset is not available for check-out.'], 422);
        }

        $assignment = AssetAssignment::create([
            'asset_id' => $asset->id,
            'user_id' => $request->user()->id,
            'checked_out_at' => now(),
            'due_date' => $request->due_date,
            'status' => 'Active',
        ]);

        $asset->update(['status' => 'In Use']);

        return response()->json(['message' => 'Checked out.', 'assignment' => $assignment], 201);
    }

    // FR-3.7: check-in aset (hanya peminjam aktif)
    public function checkIn(Request $request, Asset $asset): JsonResponse
    {
        $assignment = AssetAssignment::where('asset_id', $asset->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['Active', 'Overdue'])
            ->latest()
            ->first();

        if (! $assignment) {
            return response()->json(['message' => 'No active assignment.'], 422);
        }

        $assignment->update(['status' => 'Returned', 'checked_in_at' => now()]);
        $asset->update(['status' => 'Available']);

        return response()->json(['message' => 'Checked in.', 'assignment' => $assignment]);
    }

    // FR-4.2/4.3: cetak label QR aset (PDF)
    public function label(Asset $asset)
    {
        $payload = 'aets://asset/' . ($asset->tenant->slug ?? '') . '/' . $asset->uuid;
        $signature = base64_encode(hash_hmac('sha256', $payload, config('app.key'), true));
        $signed = $payload . '?s=' . urlencode($signature);

        $qr = (string) QrCode::format('svg')->size(170)->margin(1)->generate($signed);

        $html = '<div style="font-family: DejaVu Sans, sans-serif; text-align:center; padding:10px;">'
            . '<div style="font-size:18px; font-weight:bold;">' . e($asset->asset_code) . '</div>'
            . '<div style="font-size:12px; margin:4px 0;">' . e($asset->name) . '</div>'
            . $qr
            . '<div style="font-size:10px; margin-top:6px;">' . e($asset->asset_code) . '</div>'
            . '</div>';

        return Pdf::loadHTML($html)
            ->setPaper([0, 0, 250, 320])
            ->download('label-' . $asset->asset_code . '.pdf');
    }

}