'use client';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { useQuery } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectField } from '@/components/ui/select-field';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { notify } from '@/lib/notify';
import api from '@/lib/api';
import { useAssets } from '@/hooks/useAssets';

interface Schedule {
    id: number;
    name: string;
    interval_days: number;
    is_active: boolean;
    next_due_date?: string;
    asset?: { id: number; asset_code: string; name: string };
}

type ScheduleForm = { name: string; interval_days: string; asset_id?: string };

export default function SchedulesPage() {
    const { data: schedules = [], isLoading, refetch } = useQuery({
        queryKey: ['schedules'],
        queryFn: async () => (await api.get<Schedule[]>('/schedules')).data,
        refetchOnWindowFocus: false,
    });
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const { control, register, handleSubmit, reset } = useForm<ScheduleForm>();
    const [err, setErr] = useState<string | null>(null);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleting, setDeleting] = useState(false);

    const onSubmit = async (d: ScheduleForm) => {
        setErr(null);
        try {
            await api.post('/schedules', {
                name: d.name,
                interval_days: Number(d.interval_days),
                asset_id: d.asset_id ? Number(d.asset_id) : undefined,
            });
            notify.success('Jadwal disimpan');
            reset();
            await refetch();
        } catch (e: unknown) {
            const m = (e as { response?: { data?: { message?: string } } })?.response?.data?.message;
            setErr(m ?? 'Gagal menyimpan jadwal.');
            notify.error('Gagal', m ?? 'Gagal menyimpan jadwal.');
        }
    };

    const doRemove = async () => {
        if (deleteId == null) return;
        setDeleting(true);
        try {
            await api.delete(`/schedules/${deleteId}`);
            notify.success('Jadwal dihapus');
        } catch (e: unknown) {
            const m = (e as { response?: { data?: { message?: string } } })?.response?.data?.message;
            notify.error('Gagal', m ?? 'Gagal menghapus jadwal.');
        } finally {
            setDeleting(false);
            setDeleteId(null);
            await refetch();
        }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Jadwal Maintenance</h1>
            <form onSubmit={handleSubmit(onSubmit)} className="grid max-w-2xl grid-cols-1 gap-3 rounded-lg border bg-card p-4 md:grid-cols-3">
                <Input placeholder="Nama jadwal *" {...register('name', { required: true })} />
                <Input type="number" min="1" placeholder="Interval (hari) *" {...register('interval_days', { required: true })} />
                <SelectField
                    control={control}
                    name="asset_id"
                    options={(assetsPage?.data ?? []).map((a) => ({ value: String(a.id), label: `${a.asset_code} — ${a.name}` }))}
                    placeholder="Aset (opsional)"
                    ariaLabel="Aset"
                />
                <div className="md:col-span-3"><Button type="submit">Simpan</Button></div>
                {err && <p className="text-sm text-destructive md:col-span-3">{err}</p>}
            </form>
            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="flex flex-col gap-2">
                    {schedules.map((s) => (
                        <div key={s.id} className="flex items-center justify-between rounded-lg border bg-card p-3 text-sm">
                            <div>
                                <p className="font-medium">{s.name}</p>
                                <p className="text-xs text-muted-foreground">
                                    Tiap {s.interval_days} hari · jatuh tempo {s.next_due_date?.slice(0, 10) ?? '-'}
                                    {s.asset ? ` · ${s.asset.asset_code} — ${s.asset.name}` : ''}
                                    {s.is_active ? '' : ' · nonaktif'}
                                </p>
                            </div>
                            <Button variant="outline" onClick={() => setDeleteId(s.id)}>Hapus</Button>
                        </div>
                    ))}
                </div>
            )}

            <ConfirmDialog
                open={deleteId != null}
                onOpenChange={(o) => { if (!o) setDeleteId(null); }}
                title="Hapus jadwal maintenance?"
                confirmLabel="Hapus"
                pending={deleting}
                onConfirm={doRemove}
            />
        </div>
    );
}
