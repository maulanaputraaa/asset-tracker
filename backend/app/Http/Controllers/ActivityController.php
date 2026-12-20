<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityController extends Controller
{
    // Audit log tenant: hanya aksi yang pelakunya (causer) user tenant ini
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        return response()->json(
            Activity::with(['causer', 'subject'])
                ->whereHasMorph('causer', [User::class], fn ($q) => $q->where('tenant_id', $tenantId))
                ->latest()
                ->paginate($request->input('per_page', 25))
        );
    }
}
