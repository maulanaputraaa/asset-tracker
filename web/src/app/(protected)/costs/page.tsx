'use client';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { useQuery } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectField } from '@/components/ui/select-field';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import api from '@/lib/api';
import { notify } from '@/lib/notify';
import { ReportExportButtons } from '@/components/report/ReportExportButtons';
import { useAssets } from '@/hooks/useAssets';
import type { Paginated } from '@/types';

const CATEGORIES = ['Acquisition', 'Maintenance', 'Repair', 'Sparepart', 'Logistics', 'Operational', 'Disposal'];

interface CostEntry {
    id: number;
    category: string;
    amount: number;
    transaction_date?: string;
    description?: string;
    asset?: { id: number; asset_code: string; name: string };
}

type CostForm = {
    asset_id: string;
    category: string;
    amount: string;
    transaction_date: string;
    description?: string;
};

const fmtIDR = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

const errMsg = (e: unknown) =>
    (e as { response?: { data?: { message?: string } } })?.response?.data?.message;

interface CostAnalytics {
    total: number;
    by_category: { category: string; total: number; entries: number }[];
    top_assets: {
        asset_id: number;
        asset_code: string | null;
        name: string | null;
        maintenance_cost: number;
        purchase_cost: number | null;
        ratio_percent: number | null;
        replace_recommended: boolean;
    }[];
    monthly: { month: string; total: number }[];
}

export default function CostsPage() {
    const { data: page, isLoading, refetch } = useQuery({
        queryKey: ['costs'],
        queryFn: async () => (await api.get<Paginated<CostEntry>>('/costs')).data,
        refetchOnWindowFocus: false,
    });
    const { data: analytics, refetch: refetchAnalytics } = useQuery({
        queryKey: ['cost-analytics'],
        queryFn: async () => (await api.get<CostAnalytics>('/costs/analytics')).data,
        refetchOnWindowFocus: false,
    });
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const { register, control, handleSubmit, reset } = useForm<CostForm>({
        defaultValues: { category: CATEGORIES[0] },
    });
    const [err, setErr] = useState<string | null>(null);
    const [delId, setDelId] = useState<number | null>(null);
    const [deleting, setDeleting] = useState(false);

    const onSubmit = async (d: CostForm) => {
        setErr(null);
        try {
            await api.post('/costs', {
                asset_id: Number(d.asset_id),
                category: d.category,
                amount: Number(d.amount),
                transaction_date: d.transaction_date,
                description: d.description || undefined,
            });
            notify.success('Entri biaya disimpan');
            reset();
            await Promise.all([refetch(), refetchAnalytics()]);
        } catch (e: unknown) {
            const m = errMsg(e);
            setErr(m ?? 'Gagal menyimpan biaya.');
            notify.error('Gagal', m ?? 'Gagal menyimpan biaya.');
        }
    };

    const remove = async () => {
        if (delId == null) return;
        setDeleting(true);
        try {
            await api.delete(`/costs/${delId}`);
            notify.success('Entri biaya dihapus');
            setDelId(null);
        } catch (e: unknown) {
            notify.error('Gagal', errMsg(e) ?? 'Gagal menghapus entri biaya.');
        } finally {
            setDeleting(false);
            await Promise.all([refetch(), refetchAnalytics()]);
        }
    };

    const maxMonthly = analytics ? Math.max(1, ...analytics.monthly.map((x) => x.total)) : 1;

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold">Biaya Aset</h1>
                <ReportExportButtons type="costs" />
            </div>
            {analytics && (
                <section aria-label="Analitik biaya" className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div className="rounded-lg border bg-card p-4">
                        <p className="text-xs uppercase text-muted-foreground">Total biaya</p>
                        <p className="mt-1 text-xl font-semibold">{fmtIDR.format(analytics.total)}</p>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <p className="text-xs uppercase text-muted-foreground">Biaya per kategori</p>
                        <ul className="mt-2 flex flex-col gap-1 text-sm">
                            {analytics.by_category.map((c) => (
                                <li key={c.category} className="flex justify-between gap-2">
                                    <span>{c.category} <span className="text-muted-foreground">({c.entries})</span></span>
                                    <span className="font-medium">{fmtIDR.format(c.total)}</span>
                                </li>
                            ))}
                            {analytics.by_category.length === 0 && <li className="text-muted-foreground">Belum ada biaya.</li>}
                        </ul>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <p className="text-xs uppercase text-muted-foreground">Tren 12 bulan</p>
                        <ul className="mt-2 flex flex-col gap-1 text-xs">
                            {analytics.monthly.map((m) => (
                                <li key={m.month} className="flex items-center gap-2">
                                    <span className="w-16 shrink-0 text-muted-foreground">{m.month}</span>
                                    <span
                                        aria-hidden
                                        className="h-2 rounded bg-primary"
                                        style={{ width: `${Math.max(2, (m.total / maxMonthly) * 100)}%` }}
                                    />
                                    <span className="ml-auto">{fmtIDR.format(m.total)}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div className="rounded-lg border bg-card p-4 md:col-span-3">
                        <p className="text-xs uppercase text-muted-foreground">Aset dengan biaya pemeliharaan tertinggi</p>
                        <ul className="mt-2 flex flex-col gap-2 text-sm">
                            {analytics.top_assets.map((a) => (
                                <li key={a.asset_id} className="flex flex-wrap items-center justify-between gap-2">
                                    <span>
                                        {a.asset_code} — {a.name}
                                        {a.replace_recommended && (
                                            <span className="ml-2 rounded bg-destructive/10 px-2 py-0.5 text-xs text-destructive">
                                                Evaluasi ganti ({a.ratio_percent}% nilai perolehan)
                                            </span>
                                        )}
                                    </span>
                                    <span className="font-medium">
                                        {fmtIDR.format(a.maintenance_cost)}
                                        {a.ratio_percent !== null && !a.replace_recommended && (
                                            <span className="ml-1 text-xs text-muted-foreground">({a.ratio_percent}% nilai perolehan)</span>
                                        )}
                                    </span>
                                </li>
                            ))}
                            {analytics.top_assets.length === 0 && <li className="text-muted-foreground">Belum ada biaya pemeliharaan.</li>}
                        </ul>
                    </div>
                </section>
            )}
            <form onSubmit={handleSubmit(onSubmit)} className="grid max-w-2xl grid-cols-1 gap-3 rounded-lg border bg-card p-4 md:grid-cols-2">
                <SelectField
                    control={control}
                    name="asset_id"
                    ariaLabel="Aset"
                    placeholder="Aset *"
                    options={(assetsPage?.data ?? []).map((a) => ({
                        value: String(a.id),
                        label: `${a.asset_code} — ${a.name}`,
                    }))}
                />
                <SelectField
                    control={control}
                    name="category"
                    ariaLabel="Kategori biaya"
                    placeholder="Kategori *"
                    options={CATEGORIES.map((c) => ({ value: c, label: c }))}
                />
                <Input type="number" min="0" step="0.01" placeholder="Jumlah (IDR) *" {...register('amount', { required: true })} />
                <Input type="date" aria-label="Tanggal transaksi" {...register('transaction_date', { required: true })} />
                <Input placeholder="Keterangan" {...register('description')} />
                <div className="flex items-end"><Button type="submit">Simpan</Button></div>
                {err && <p className="text-sm text-destructive md:col-span-2">{err}</p>}
            </form>
            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="flex flex-col gap-2">
                    {(page?.data ?? []).map((c) => (
                        <div key={c.id} className="flex items-center justify-between rounded-lg border bg-card p-3 text-sm">
                            <div>
                                <p className="font-medium">{c.asset ? `${c.asset.asset_code} — ${c.asset.name}` : `Aset #${c.id}`}</p>
                                <p className="text-xs text-muted-foreground">{c.category} · {c.transaction_date?.slice(0, 10) ?? '-'} {c.description ? `· ${c.description}` : ''}</p>
                            </div>
                            <div className="flex items-center gap-3">
                                <span className="font-medium">{fmtIDR.format(c.amount)}</span>
                                <Button variant="outline" onClick={() => setDelId(c.id)}>Hapus</Button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
            <ConfirmDialog
                open={delId !== null}
                title="Hapus entri biaya?"
                pending={deleting}
                onOpenChange={(o) => { if (!o) setDelId(null); }}
                onConfirm={remove}
            />
        </div>
    );
}
