'use client';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { useQuery } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api from '@/lib/api';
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

export default function BudgetsPage() {
    const { data: budgets = [], isLoading, refetch } = useQuery({
        queryKey: ['budgets'],
        queryFn: async () => (await api.get<Budget[]>('/budgets')).data,
        refetchOnWindowFocus: false,
    });
    const { data: sites = [] } = useSites();
    const { register, handleSubmit, reset } = useForm<BudgetForm>();
    const [err, setErr] = useState<string | null>(null);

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
            reset();
            await refetch();
        } catch (e: unknown) {
            const m = (e as { response?: { data?: { message?: string } } })?.response?.data?.message;
            setErr(m ?? 'Gagal menyimpan anggaran.');
        }
    };

    const remove = async (id: number) => {
        if (!window.confirm('Hapus anggaran?')) return;
        try {
            await api.delete(`/budgets/${id}`);
        } finally {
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
                <select {...register('site_id')} className="h-8 rounded-lg border border-input bg-transparent px-2.5 text-sm" aria-label="Site">
                    <option value="">Semua site</option>
                    {sites.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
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
                                <Button variant="outline" onClick={() => remove(b.id)}>Hapus</Button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
