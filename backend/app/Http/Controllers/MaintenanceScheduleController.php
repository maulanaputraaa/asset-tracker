<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaintenanceScheduleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(MaintenanceSchedule::with(['asset', 'categories'])->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'interval_days' => 'required|integer|min:1',
            'asset_id' => 'nullable|exists:assets,id',
            'is_active' => 'boolean',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:asset_categories,id',
        ]);

        $schedule = MaintenanceSchedule::create([
            'asset_id' => $request->asset_id,
            'name' => $request->name,
            'interval_days' => $request->interval_days,
            'is_active' => $request->boolean('is_active', true),
            'last_run_date' => now(),
            'next_due_date' => now()->addDays($request->interval_days),
        ]);

        if ($request->has('category_ids')) {
            $schedule->categories()->sync($request->category_ids);
        }

        return response()->json($schedule->load(['asset', 'categories']), 201);
    }

    public function show(MaintenanceSchedule $maintenanceSchedule): JsonResponse
    {
        return response()->json($maintenanceSchedule->load(['asset', 'categories', 'workOrders']));
    }

    public function update(Request $request, MaintenanceSchedule $maintenanceSchedule): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'interval_days' => 'sometimes|integer|min:1',
            'asset_id' => 'nullable|exists:assets,id',
            'is_active' => 'boolean',
            'category_ids' => 'nullable|array',
        ]);

        $data = $request->only(['name', 'interval_days', 'asset_id', 'is_active']);
        if (isset($data['interval_days'])) {
            $start = $maintenanceSchedule->last_run_date ?? now();
            $data['next_due_date'] = $start->copy()->addDays($data['interval_days']);
        }

        $maintenanceSchedule->update($data);

        if ($request->has('category_ids')) {
            $maintenanceSchedule->categories()->sync($request->category_ids);
        }

        return response()->json($maintenanceSchedule->load(['asset', 'categories']));
    }

    public function destroy(MaintenanceSchedule $maintenanceSchedule): JsonResponse
    {
        $maintenanceSchedule->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}