<?php

namespace App\Http\Controllers;

use App\Models\LocationHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class LocationHistoryController extends Controller
{
    public function index(): JsonResponse
    {
        $query = LocationHistory::with(['asset', 'changedBy']);

        if (request()->filled('asset_id')) {
            $query->where('asset_id', request()->asset_id);
        }

        return response()->json($query->latest()->paginate(20));
    }
}