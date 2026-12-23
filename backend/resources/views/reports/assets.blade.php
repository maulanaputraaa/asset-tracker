<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Aset</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { color: #6b7280; margin-bottom: 12px; }
        .summary span { display: inline-block; margin-right: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; }
        th { background: #f3f4f6; }
        td.num { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Daftar Aset</h1>
    <div class="meta">Dibuat {{ $generatedAt }} · {{ $assets->count() }} aset</div>
    <div class="summary">
        @foreach ($summary as $status => $count)
            <span>{{ $status }}: {{ $count }}</span>
        @endforeach
    </div>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Site</th>
                <th>Status</th>
                <th>Merek</th>
                <th>Serial</th>
                <th>Tgl Beli</th>
                <th>Harga Beli</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($assets as $a)
                <tr>
                    <td>{{ $a->asset_code }}</td>
                    <td>{{ $a->name }}</td>
                    <td>{{ $a->category?->name }}</td>
                    <td>{{ $a->site?->name }}</td>
                    <td>{{ $a->status }}</td>
                    <td>{{ $a->brand }}</td>
                    <td>{{ $a->serial_number }}</td>
                    <td>{{ $a->purchase_date?->format('Y-m-d') }}</td>
                    <td class="num">{{ $a->purchase_cost !== null ? number_format((float) $a->purchase_cost, 2, ',', '.') : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">Tidak ada aset.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
