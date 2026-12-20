<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(AssetCategory::latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('asset_categories', 'name')->where('tenant_id', $tenantId)],
            'custom_fields' => 'nullable|array',
        ]);

        $category = AssetCategory::create([
            'name' => $request->name,
            'custom_fields' => $request->input('custom_fields'),
        ]);

        return response()->json($category, 201);
    }

    public function show(AssetCategory $assetCategory): JsonResponse
    {
        return response()->json($assetCategory);
    }

    public function update(Request $request, AssetCategory $assetCategory): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $request->validate([
            'name' => ['sometimes', 'string', 'max:255',
                Rule::unique('asset_categories', 'name')->where('tenant_id', $tenantId)->ignore($assetCategory->id)],
            'custom_fields' => 'nullable|array',
        ]);

        $assetCategory->update($request->only(['name', 'custom_fields']));

        return response()->json($assetCategory);
    }

    public function destroy(AssetCategory $assetCategory): JsonResponse
    {
        $assetCategory->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}