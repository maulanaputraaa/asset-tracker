<?php

namespace App\Jobs;

use App\Exports\TableExport;
use App\Models\Asset;
use App\Models\CostEntry;
use App\Models\WorkOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

// Laporan dibuat di queue worker (tanpa sesi login) sehingga tenant_id difilter manual.
class GenerateReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $reportId,
        public string $type,
        public string $format,
        public array $filters,
        public int $tenantId,
        public int $userId,
    ) {
    }

    public function handle(): void
    {
        [$title, $columns, $rows, $summary] = $this->data();
        $ext = $this->format === 'pdf' ? 'pdf' : 'xlsx';
        $path = "reports/{$this->reportId}.{$ext}";

        if ($this->format === 'pdf') {
            $pdf = Pdf::loadView('reports.table', [
                'title' => $title,
                'columns' => $columns,
                'rows' => $rows,
                'summary' => $summary,
                'generatedAt' => now()->format('d-m-Y H:i'),
            ])->output();
            Storage::disk('local')->put($path, $pdf);
        } else {
            Excel::store(new TableExport($columns, $rows), $path, 'local');
        }

        Cache::put("report:{$this->reportId}", [
            'status' => 'done',
            'user_id' => $this->userId,
            'path' => $path,
            'name' => $this->slug($title) . '-' . now()->format('Ymd-His') . '.' . $ext,
        ], 3600);
    }

    private function data(): array
    {
        $t = $this->tenantId;

        return match ($this->type) {
            'costs' => $this->costs($t),
            'workorders' => $this->workOrders($t),
            default => $this->assets($t),
        };
    }

    private function assets(int $tenantId): array
    {
        $f = $this->filters;
        $assets = Asset::withoutTenantScope()->with(['category', 'site'])
            ->where('tenant_id', $tenantId)
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['site_id'] ?? null, fn ($q, $v) => $q->where('site_id', $v))
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['search'] ?? null, fn ($q, $v) => $q->where(fn ($q2) => $q2->where('name', 'like', "%{$v}%")
                ->orWhere('asset_code', 'like', "%{$v}%")
                ->orWhere('serial_number', 'like', "%{$v}%")))
            ->orderBy('asset_code')->get();

        return [
            'Laporan Daftar Aset',
            ['Kode Aset', 'Nama', 'Kategori', 'Site', 'Status', 'Merek', 'Serial', 'Tgl Beli', 'Harga Beli'],
            $assets->map(fn (Asset $a) => [
                $a->asset_code, $a->name, $a->category?->name, $a->site?->name, $a->status,
                $a->brand, $a->serial_number, $a->purchase_date?->format('Y-m-d'),
                $a->purchase_cost !== null ? number_format((float) $a->purchase_cost, 2, ',', '.') : '',
            ])->all(),
            $assets->countBy('status')->all(),
        ];
    }

    private function costs(int $tenantId): array
    {
        $f = $this->filters;
        $entries = CostEntry::withoutTenantScope()->with(['asset', 'vendor'])
            ->where('tenant_id', $tenantId)
            ->when($f['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->orderBy('transaction_date')->get();

        return [
            'Laporan Biaya Aset',
            ['Tanggal', 'Aset', 'Kategori', 'Vendor', 'Jumlah', 'Mata Uang', 'No. Invoice', 'Deskripsi'],
            $entries->map(fn (CostEntry $c) => [
                $c->transaction_date?->format('Y-m-d'), $c->asset?->asset_code, $c->category,
                $c->vendor?->name, number_format((float) $c->amount, 2, ',', '.'), $c->currency,
                $c->invoice_number, $c->description,
            ])->all(),
            ['Total' => number_format((float) $entries->sum('amount'), 2, ',', '.')],
        ];
    }

    private function workOrders(int $tenantId): array
    {
        $f = $this->filters;
        $orders = WorkOrder::withoutTenantScope()->with(['asset', 'technician'])
            ->where('tenant_id', $tenantId)
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->latest()->get();

        return [
            'Laporan Work Order',
            ['Tanggal', 'Tipe', 'Judul', 'Aset', 'Teknisi', 'Status', 'Prioritas', 'Estimasi Biaya', 'Aktual Biaya'],
            $orders->map(fn (WorkOrder $w) => [
                $w->created_at?->format('Y-m-d'), $w->type, $w->title, $w->asset?->asset_code,
                $w->technician?->name, $w->status, $w->priority, $w->estimated_cost, $w->actual_cost,
            ])->all(),
            $orders->countBy('status')->all(),
        ];
    }

    private function slug(string $title): string
    {
        return strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
    }
}
