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

export default function CostsPage() {
    const { data: page, isLoading, refetch } = useQuery({
        queryKey: ['costs'],
        queryFn: async () => (await api.get<Paginated<CostEntry>>('/costs')).data,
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
            await refetch();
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
            await refetch();
        }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Biaya Aset</h1>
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
