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
import { useSites } from '@/hooks/useMasterData';

interface Budget {
    id: number;
    name: string;
    allocated_amount: number;
    start_date: string;
    end_date: string;
    site?: { id: number; name: string };
}

type BudgetForm = {
    name: string;
    allocated_amount: string;
    start_date: string;
    end_date: string;
    site_id?: string;
};

const fmtIDR = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

const errMsg = (e: unknown) =>
    (e as { response?: { data?: { message?: string } } })?.response?.data?.message;

export default function BudgetsPage() {
    const { data: budgets = [], isLoading, refetch } = useQuery({
        queryKey: ['budgets'],
        queryFn: async () => (await api.get<Budget[]>('/budgets')).data,
        refetchOnWindowFocus: false,
    });
    const { data: sites = [] } = useSites();
    const { register, control, handleSubmit, reset } = useForm<BudgetForm>();
    const [err, setErr] = useState<string | null>(null);
    const [delId, setDelId] = useState<number | null>(null);
    const [deleting, setDeleting] = useState(false);

    const onSubmit = async (d: BudgetForm) => {
        setErr(null);
        try {
            await api.post('/budgets', {
                name: d.name,
                allocated_amount: Number(d.allocated_amount),
                start_date: d.start_date,
                end_date: d.end_date,
                site_id: d.site_id ? Number(d.site_id) : undefined,
            });
            notify.success('Anggaran disimpan');
            reset();
            await refetch();
        } catch (e: unknown) {
            const m = errMsg(e);
            setErr(m ?? 'Gagal menyimpan anggaran.');
            notify.error('Gagal', m ?? 'Gagal menyimpan anggaran.');
        }
    };

    const remove = async () => {
        if (delId == null) return;
        setDeleting(true);
        try {
            await api.delete(`/budgets/${delId}`);
            notify.success('Anggaran dihapus');
            setDelId(null);
        } catch (e: unknown) {
            notify.error('Gagal', errMsg(e) ?? 'Gagal menghapus anggaran.');
        } finally {
            setDeleting(false);
            await refetch();
        }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Anggaran</h1>
            <form onSubmit={handleSubmit(onSubmit)} className="grid max-w-2xl grid-cols-1 gap-3 rounded-lg border bg-card p-4 md:grid-cols-2">
                <Input placeholder="Nama anggaran *" {...register('name', { required: true })} />
                <Input type="number" min="0" step="0.01" placeholder="Alokasi (IDR) *" {...register('allocated_amount', { required: true })} />
                <Input type="date" aria-label="Mulai" {...register('start_date', { required: true })} />
                <Input type="date" aria-label="Selesai" {...register('end_date', { required: true })} />
                <SelectField
                    control={control}
                    name="site_id"
                    ariaLabel="Site"
                    placeholder="Semua site"
                    options={sites.map((s) => ({ value: String(s.id), label: s.name }))}
                />
                <div className="flex items-end"><Button type="submit">Simpan</Button></div>
                {err && <p className="text-sm text-destructive md:col-span-2">{err}</p>}
            </form>
            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="flex flex-col gap-2">
                    {budgets.map((b) => (
                        <div key={b.id} className="flex items-center justify-between rounded-lg border bg-card p-3 text-sm">
                            <div>
                                <p className="font-medium">{b.name}</p>
                                <p className="text-xs text-muted-foreground">
                                    {b.start_date?.slice(0, 10)} s/d {b.end_date?.slice(0, 10)} {b.site ? `· ${b.site.name}` : ''}
                                </p>
                            </div>
                            <div className="flex items-center gap-3">
                                <span className="font-medium">{fmtIDR.format(b.allocated_amount)}</span>
                                <Button variant="outline" onClick={() => setDelId(b.id)}>Hapus</Button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
            <ConfirmDialog
                open={delId !== null}
                title="Hapus anggaran?"
                pending={deleting}
                onOpenChange={(o) => { if (!o) setDelId(null); }}
                onConfirm={remove}
            />
        </div>
    );
}
