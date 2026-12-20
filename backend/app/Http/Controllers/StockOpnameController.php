<?php

namespace App\Http\Controllers;

use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Asset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockOpnameController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = StockOpname::with(['site', 'items.asset'])
            ->when($request->site_id, fn($q) => $q->where('site_id', $request->site_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status));

        return response()->json($query->latest()->paginate($request->input('per_page', 15)));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'site_id' => 'required|exists:sites,id',
        ]);

        $opname = StockOpname::create([
            'name' => $request->name,
            'site_id' => $request->site_id,
            'status' => 'Draft',
            'started_at' => now(),
        ]);

        Asset::where('site_id', $request->site_id)->get()->each(function (Asset $asset) use ($opname) {
            StockOpnameItem::create([
                'stock_opname_id' => $opname->id,
                'asset_id' => $asset->id,
                'expected_count' => 1,
                'actual_count' => 0,
                'status' => 'Not Scanned',
            ]);
        });

        $opname->update(['status' => 'In Progress']);

        return response()->json($opname->load('items.asset'), 201);
    }

    public function show(StockOpname $stockOpname): JsonResponse
    {
        return response()->json($stockOpname->load('site', 'items.asset'));
    }

    public function update(Request $request, StockOpname $stockOpname): JsonResponse
    {
        $request->validate([
            'status' => 'sometimes|in:In Progress,Completed,Cancelled',
        ]);

        $stockOpname->update($request->only(['status']));

        return response()->json($stockOpname);
    }

    public function destroy(StockOpname $stockOpname): JsonResponse
    {
        $stockOpname->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    /**
     * POST /api/stock-opnames/{stockOpname}/scan
     */
    public function scanAsset(StockOpname $stockOpname, Request $request): JsonResponse
    {
        if ($stockOpname->status !== 'In Progress') {
            return response()->json(['message' => 'Opname must be In Progress to scan.'], 422);
        }

        $request->validate([
            'asset_uuid' => 'required|string',
            'quantity' => 'nullable|integer|min:1',
            'location_id' => 'nullable|integer|exists:locations,id',
        ]);

        $asset = Asset::withoutTenantScope()
            ->where('tenant_id', $stockOpname->tenant_id)
            ->where('uuid', $request->asset_uuid)
            ->first();

        if (! $asset) {
            StockOpnameItem::updateOrCreate(
                ['stock_opname_id' => $stockOpname->id, 'asset_id' => null, 'external_uuid' => $request->asset_uuid],
                ['status' => 'Unregistered', 'scanned_at' => now()]
            );

            return response()->json(['message' => 'Aset tidak terdaftar.'], 200);
        }

        $item = StockOpnameItem::firstOrNew([
            'stock_opname_id' => $stockOpname->id,
            'asset_id' => $asset->id,
        ]);

        $item->expected_count = $item->expected_count ?? 1;
        $item->actual_count = ($item->actual_count ?? 0) + ($request->quantity ?? 1);
        $item->scanned_location_id = $request->location_id;
        $wrongLocation = $request->location_id && (int) $asset->location_id !== (int) $request->location_id;
        $item->status = $wrongLocation ? 'Wrong Location'
            : ($item->actual_count >= $item->expected_count ? 'Found' : 'Partial');
        $item->scanned_at = now();
        $item->save();

        return response()->json([
            'message' => $wrongLocation ? 'Salah lokasi.' : 'Scanned.',
            'asset' => $asset->only(['id', 'name', 'asset_code', 'location_id']),
            'item_status' => $item->status,
        ]);
    }

    /**
     * POST /api/stock-opnames/{stockOpname}/finalize
     */
    public function finalize(StockOpname $stockOpname): JsonResponse
    {
        if ($stockOpname->status !== 'In Progress') {
            return response()->json(['message' => 'Opname must be In Progress to finalize.'], 422);
        }

        // FR-5.3: item yang tak pernah discan dianggap hilang
        $stockOpname->items()->where('status', 'Not Scanned')->update(['status' => 'Missing']);

        $items = $stockOpname->items();
        $totalExpected = $items->sum('expected_count');
        $totalActual = $items->sum('actual_count');

        $stockOpname->update([
            'status' => 'Completed',
            'completed_at' => now(),
            'discrepancy_expected' => $totalExpected,
            'discrepancy_actual' => $totalActual,
        ]);

        return response()->json([
            'message' => 'Opname finalized.',
            'stats' => [
                'total_items' => $stockOpname->items()->count(),
                'found' => $stockOpname->items()->where('status', 'Found')->count(),
                'missing' => $stockOpname->items()->where('status', 'Missing')->count(),
                'wrong_location' => $stockOpname->items()->where('status', 'Wrong Location')->count(),
                'unregistered' => $stockOpname->items()->where('status', 'Unregistered')->count(),
                'expected_qty' => $totalExpected,
                'actual_qty' => $totalActual,
                'difference' => $totalExpected - $totalActual,
            ],
        ]);
    }

}