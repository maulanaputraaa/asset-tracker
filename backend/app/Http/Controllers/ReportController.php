<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function queue(Request $request, string $report, string $format): JsonResponse
    {
        abort_unless(in_array($report, ['assets', 'costs', 'workorders'], true) && in_array($format, ['pdf', 'excel'], true), 404);

        $id = (string) Str::uuid();
        $user = $request->user();
        Cache::put("report:{$id}", ['status' => 'pending', 'user_id' => $user->id], 3600);

        GenerateReport::dispatch(
            $id, $report, $format,
            $request->only(['status', 'site_id', 'category_id', 'search', 'category', 'type']),
            (int) $user->tenant_id, (int) $user->id
        );

        return response()->json(['id' => $id, 'status' => 'pending'], 202);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $report = Cache::get("report:{$id}");
        abort_unless($report && (int) $report['user_id'] === (int) $request->user()->id, 404);

        return response()->json([
            'status' => $report['status'],
            'download' => $report['status'] === 'done' ? url("/api/reports/exports/{$id}/download") : null,
        ]);
    }

    public function download(Request $request, string $id)
    {
        $report = Cache::get("report:{$id}");
        abort_unless($report && (int) $report['user_id'] === (int) $request->user()->id && $report['status'] === 'done', 404);

        return Storage::disk('local')->download($report['path'], $report['name']);
    }
}
