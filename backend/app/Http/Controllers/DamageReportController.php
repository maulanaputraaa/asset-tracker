<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Asset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controller;

class DamageReportController extends Controller
{
    public function index(): JsonResponse
    {
        $reports = DamageReport::with(['asset', 'reporter'])
            ->when(request()->filled('asset_id'), fn($q) => $q->where('asset_id', request()->asset_id))
            ->latest()->paginate(20);

        return response()->json($reports);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'complaint' => 'required|string|max:2000',
            'photo' => 'nullable|file|max:2048',
        ]);

        $asset = Asset::findOrFail($request->input('asset_id'));

        $data = $request->only(['asset_id', 'complaint']);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('damage_reports', 'public');
        }

        $data['tenant_id'] = $asset->tenant_id;
        if ($request->user()) {
            $data['reported_by'] = $request->user()->id;
        }
        $data['status'] = 'Pending';

        $report = DamageReport::create($data);

        return response()->json($report, 201);
    }

    public function show(DamageReport $damageReport): JsonResponse
    {
        return response()->json($damageReport->load(['asset', 'reporter']));
    }

    public function update(Request $request, DamageReport $damageReport): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:Pending,Triage,Done',
        ]);

        $damageReport->update(['status' => $request->status]);

        return response()->json($damageReport->load(['asset', 'reporter']));
    }
}