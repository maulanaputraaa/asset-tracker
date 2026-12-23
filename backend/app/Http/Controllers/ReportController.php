<?php

namespace App\Http\Controllers;

use App\Exports\AssetsExport;
use App\Models\Asset;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function assetsPdf(Request $request)
    {
        $assets = $this->query($request)->get();
        $summary = $assets->countBy('status');

        return Pdf::loadView('reports.assets', [
            'assets' => $assets,
            'summary' => $summary,
            'generatedAt' => now()->format('d-m-Y H:i'),
        ])->download('laporan-aset-' . now()->format('Ymd-His') . '.pdf');
    }

    public function assetsExcel(Request $request)
    {
        return Excel::download(new AssetsExport($request->only(['status', 'site_id', 'category_id', 'search'])),
            'laporan-aset-' . now()->format('Ymd-His') . '.xlsx');
    }

    private function query(Request $request)
    {
        return Asset::with(['category', 'site'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->site_id, fn ($q, $v) => $q->where('site_id', $v))
            ->when($request->category_id, fn ($q, $v) => $q->where('category_id', $v))
            ->when($request->search, fn ($q, $v) => $q->where(fn ($q2) => $q2->where('name', 'like', "%{$v}%")
                ->orWhere('asset_code', 'like', "%{$v}%")
                ->orWhere('serial_number', 'like', "%{$v}%")))
            ->orderBy('asset_code');
    }
}
