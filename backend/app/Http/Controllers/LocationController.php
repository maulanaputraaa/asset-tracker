<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Location::with('parent', 'site')
            ->when($request->site_id, fn ($q) => $q->where('site_id', $request->site_id))
            ->when($request->parent_id, fn ($q) => $q->where('parent_id', $request->parent_id));

        return response()->json($query->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:50',
                Rule::unique('locations', 'code')->where('tenant_id', $tenantId)],
            'parent_id' => ['nullable', Rule::exists('locations', 'id')->where('tenant_id', $tenantId)],
        ]);

        $location = Location::create($request->only(['site_id', 'name', 'code', 'parent_id']));

        return response()->json($location->load('parent', 'site'), 201);
    }

    public function show(Location $location): JsonResponse
    {
        return response()->json($location->load('parent.site', 'children', 'assets'));
    }

    public function update(Request $request, Location $location): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => ['sometimes', 'nullable', 'string', 'max:50',
                Rule::unique('locations', 'code')->where('tenant_id', $tenantId)->ignore($location->id)],
            'parent_id' => ['nullable', Rule::exists('locations', 'id')
                ->where('tenant_id', $tenantId)
                ->where('id', '!=', $location->id)],
        ]);

        $location->update($request->only(['name', 'code', 'parent_id']));

        return response()->json($location->load('parent', 'site'));
    }

    public function destroy(Location $location): JsonResponse
    {
        $location->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}