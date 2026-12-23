<?php

namespace App\Exports;

use App\Models\Asset;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AssetsExport implements FromCollection, WithHeadings
{
    public function __construct(private array $filters = [])
    {
    }

    public function collection(): Collection
    {
        return Asset::with(['category', 'site'])
            ->when($this->filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($this->filters['site_id'] ?? null, fn ($q, $v) => $q->where('site_id', $v))
            ->when($this->filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($this->filters['search'] ?? null, fn ($q, $v) => $q->where(fn ($q2) => $q2->where('name', 'like', "%{$v}%")
                ->orWhere('asset_code', 'like', "%{$v}%")
                ->orWhere('serial_number', 'like', "%{$v}%")))
            ->orderBy('asset_code')
            ->get()
            ->map(fn (Asset $a) => [
                $a->asset_code,
                $a->name,
                $a->category?->name,
                $a->site?->name,
                $a->status,
                $a->brand,
                $a->serial_number,
                $a->purchase_date?->format('Y-m-d'),
                $a->purchase_cost,
            ]);
    }

    public function headings(): array
    {
        return ['Kode Aset', 'Nama', 'Kategori', 'Site', 'Status', 'Merek', 'Serial', 'Tgl Beli', 'Harga Beli'];
    }
}
