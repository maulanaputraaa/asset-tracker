'use client';

import { useState, useEffect } from 'react';
import { useForm } from 'react-hook-form';
import { useAssets, useCreateAsset } from '@/hooks/useAssets';
import { useCategories, useSites } from '@/hooks/useMasterData';
import { AssetTable } from '@/components/assets/AssetTable';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectBox, SelectField } from '@/components/ui/select-field';
import { notify } from '@/lib/notify';
import api, { apiError } from '@/lib/api';
import { useAuthStore } from '@/stores/authStore';
import {
    ASSET_STATUSES,
    type AssetFilters,
} from '@/types';

type AssetForm = {
    name: string;
    category_id: string;
    site_id: string;
    brand?: string;
    serial_number?: string;
    purchase_cost?: string;
    purchase_date?: string;
};

function CreateAssetForm({ onDone }: { onDone: () => void }) {
    const { data: categories = [] } = useCategories();
    const { data: sites = [] } = useSites();
    const createMut = useCreateAsset();
    const { register, handleSubmit, reset, control } = useForm<AssetForm>();
    const [err, setErr] = useState<string | null>(null);

    const onSubmit = async (d: AssetForm) => {
        setErr(null);
        if (!d.category_id || !d.site_id) {
            setErr('Kategori dan site wajib dipilih.');
            return;
        }
        try {
            await createMut.mutateAsync({
                name: d.name,
                category_id: Number(d.category_id),
                site_id: Number(d.site_id),
                brand: d.brand || undefined,
                serial_number: d.serial_number || undefined,
                purchase_cost: d.purchase_cost ? Number(d.purchase_cost) : undefined,
                purchase_date: d.purchase_date || undefined,
            });
            reset();
            notify.success('Aset tersimpan');
            onDone();
        } catch (e: unknown) {
            const m = (e as { response?: { data?: { message?: string } } })?.response?.data?.message;
            setErr(m ?? 'Gagal menyimpan aset.');
            notify.error('Gagal', m ?? 'Gagal menyimpan aset.');
        }
    };

    return (
        <form onSubmit={handleSubmit(onSubmit)} className="grid grid-cols-1 gap-3 rounded-lg border bg-card p-4 md:grid-cols-3">
            <Input placeholder="Nama aset *" {...register('name', { required: true })} />
            <SelectField
                control={control}
                name="category_id"
                options={categories.map((c) => ({ value: String(c.id), label: c.name }))}
                placeholder="Kategori *"
                ariaLabel="Kategori"
            />
            <SelectField
                control={control}
                name="site_id"
                options={sites.map((s) => ({ value: String(s.id), label: s.name }))}
                placeholder="Site *"
                ariaLabel="Site"
            />
            <Input placeholder="Merek" {...register('brand')} />
            <Input placeholder="Serial number" {...register('serial_number')} />
            <Input type="number" min="0" step="0.01" placeholder="Harga perolehan" {...register('purchase_cost')} />
            <Input type="date" aria-label="Tanggal beli" {...register('purchase_date')} />
            {err && <p className="text-sm text-destructive md:col-span-3">{err}</p>}
            <div className="md:col-span-3">
                <Button type="submit" disabled={createMut.isPending}>Simpan Aset</Button>
            </div>
        </form>
    );
}

export default function AssetsPage() {
    const [filters, setFilters] = useState<AssetFilters>({ per_page: 15, page: 1 });
    const [searchInput, setSearchInput] = useState('');

    const { data, isLoading, isFetching } = useAssets(filters);
    const categories = useCategories();
    const sites = useSites();
    const role = useAuthStore((s) => s.user?.role);
    const [showCreate, setShowCreate] = useState(false);

    // Debounce search → commit ke filters & reset ke hal. 1
    useEffect(() => {
        const t = setTimeout(() => {
            setFilters((f) => ({ ...f, search: searchInput || undefined, page: 1 }));
        }, 400);
        return () => clearTimeout(t);
    }, [searchInput]);

    const set = (patch: Partial<AssetFilters>) =>
        setFilters((f) => ({ ...f, ...patch, page: 1 }));

    const [exporting, setExporting] = useState(false);
    const downloadReport = async (fmt: 'pdf' | 'excel') => {
        setExporting(true);
        try {
            const qs = new URLSearchParams();
            for (const [k, v] of Object.entries(filters)) {
                if (v != null && v !== '' && k !== 'page' && k !== 'per_page') qs.set(k, String(v));
            }
            const res = await api.get(`/reports/assets/${fmt}?${qs}`, { responseType: 'blob' });
            const url = URL.createObjectURL(res.data as Blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `laporan-aset.${fmt === 'excel' ? 'xlsx' : 'pdf'}`;
            a.click();
            URL.revokeObjectURL(url);
        } catch (e) {
            notify.error('Gagal', apiError(e));
        } finally {
            setExporting(false);
        }
    };

    const total = data?.total ?? 0;
    const currentPage = data?.current_page ?? 1;
    const lastPage = data?.last_page ?? 1;

    return (
        <div className="flex flex-col gap-6">
            {/* Judul + jumlah */}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-semibold">Daftar Aset</h1>
                    <p className="text-sm text-muted-foreground">{total} aset terdaftar</p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" disabled={exporting} onClick={() => downloadReport('pdf')}>
                        Ekspor PDF
                    </Button>
                    <Button variant="outline" disabled={exporting} onClick={() => downloadReport('excel')}>
                        Ekspor Excel
                    </Button>
                    {role === 'admin' && (
                        <Button variant="outline" onClick={() => setShowCreate((v) => !v)}>
                            {showCreate ? 'Tutup Form' : 'Tambah Aset'}
                        </Button>
                    )}
                </div>
            </div>

            {showCreate && role === 'admin' && <CreateAssetForm onDone={() => setShowCreate(false)} />}

            {/* Filter bar */}
            <div className="grid grid-cols-1 gap-3 rounded-lg border bg-card p-4 md:grid-cols-4">
                <Input
                    placeholder="Cari kode, nama, seri…"
                    value={searchInput}
                    onChange={(e) => setSearchInput(e.target.value)}
                    aria-label="Pencarian aset"
                />
                <SelectBox
                    value={filters.status ?? ''}
                    onChange={(v) => set({ status: (v || undefined) as AssetFilters['status'] })}
                    options={ASSET_STATUSES.map((s) => ({ value: s, label: s }))}
                    placeholder="Semua status"
                    ariaLabel="Filter status"
                />
                <SelectBox
                    value={filters.category_id != null ? String(filters.category_id) : ''}
                    onChange={(v) => set({ category_id: v ? Number(v) : undefined })}
                    options={(categories.data ?? []).map((c) => ({ value: String(c.id), label: c.name }))}
                    placeholder="Semua kategori"
                    ariaLabel="Filter kategori"
                />
                <SelectBox
                    value={filters.site_id != null ? String(filters.site_id) : ''}
                    onChange={(v) => set({ site_id: v ? Number(v) : undefined })}
                    options={(sites.data ?? []).map((s) => ({ value: String(s.id), label: s.name }))}
                    placeholder="Semua site"
                    ariaLabel="Filter site"
                />
            </div>

            {/* Tabel */}
            <div className="rounded-lg border bg-card p-4">
                <AssetTable assets={data?.data ?? []} loading={isLoading || isFetching} />
            </div>

            {/* Pagination */}
            {lastPage > 1 && (
                <div className="flex items-center justify-between text-sm">
                    <span className="text-muted-foreground">
                        Halaman {currentPage} dari {lastPage}
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            disabled={currentPage <= 1}
                            onClick={() => set({ page: currentPage - 1 })}
                        >
                            Sebelumnya
                        </Button>
                        <Button
                            variant="outline"
                            disabled={currentPage >= lastPage}
                            onClick={() => set({ page: currentPage + 1 })}
                        >
                            Berikutnya
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}