<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiteController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Site::latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('sites', 'code')->where('tenant_id', $tenantId)],
            'address' => 'nullable|string',
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
        ]);

        $site = Site::create($request->only(['name', 'code', 'address', 'manager_id']));

        return response()->json($site, 201);
    }

    public function show(Site $site): JsonResponse
    {
        return response()->json($site->load(['assets', 'locations', 'manager']));
    }

    public function update(Request $request, Site $site): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => ['sometimes', 'string', 'max:50',
                Rule::unique('sites', 'code')->where('tenant_id', $tenantId)->ignore($site->id)],
            'address' => 'nullable|string',
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
        ]);

        $site->update($request->only(['name', 'code', 'address', 'manager_id']));

        return response()->json($site);
    }

    public function destroy(Site $site): JsonResponse
    {
        $site->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}