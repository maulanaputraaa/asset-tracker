'use client';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectField } from '@/components/ui/select-field';
import { notify } from '@/lib/notify';
import { ReportExportButtons } from '@/components/report/ReportExportButtons';
import { useAssets } from '@/hooks/useAssets';
import { useAuthStore } from '@/stores/authStore';
import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import api, { apiError } from '@/lib/api';
import {
    useWorkOrders, useCreateWorkOrder, useUpdateWorkOrder,
    useStartWorkOrder, useCompleteWorkOrder,
} from '@/hooks/useWorkOrders';

type WorkOrderForm = {
    asset_id: string;
    type: 'Preventive' | 'Corrective' | 'Inspection';
    title: string;
    priority?: 'low' | 'medium' | 'high' | 'urgent';
    due_date?: string;
    technician_id?: string;
};

const WO_TYPES = ['Preventive', 'Corrective', 'Inspection'] as const;
const WO_PRIORITIES = ['low', 'medium', 'high', 'urgent'] as const;

export default function WorkOrdersPage() {
    const { data: page, isLoading } = useWorkOrders({});
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const createMut = useCreateWorkOrder();
    const updateMut = useUpdateWorkOrder();
    const startMut = useStartWorkOrder();
    const completeMut = useCompleteWorkOrder();
    const [actual, setActual] = useState<Record<number, { cost: string; hours: string }>>({});
    const [err, setErr] = useState<string | null>(null);
    const complete = async (id: number) => {
        setErr(null);
        try {
            await completeMut.mutateAsync({
                id,
                actual_cost: Number(actual[id]?.cost) || undefined,
                actual_hours: Number(actual[id]?.hours) || undefined,
            });
            notify.success('Work order selesai');
        } catch (e) {
            setErr(apiError(e));
            notify.error('Gagal', apiError(e));
        }
    };
    const { register, handleSubmit, reset, control } = useForm<WorkOrderForm>({
        defaultValues: { type: 'Preventive', priority: 'medium' },
    });
    // API menolak karyawan (403); UI ikut sembunyikan aksi tulis
    const role = useAuthStore((s) => s.user?.role);
    const canEdit = role === 'admin' || role === 'teknisi';
    const { data: usersPage } = useQuery({
        queryKey: ['users', 'teknisi'],
        queryFn: async () => (await api.get<{ data: { id: number; name: string }[] }>('/users', {
            params: { role: 'teknisi', per_page: 100 },
        })).data,
        enabled: canEdit,
    });
    const technicians = usersPage?.data ?? [];

    const onSubmit = async (d: WorkOrderForm) => {
        if (!d.asset_id) {
            setErr('Aset wajib dipilih.');
            return;
        }
        setErr(null);
        try {
            await createMut.mutateAsync({
                asset_id: Number(d.asset_id),
                type: d.type,
                title: d.title,
                priority: d.priority,
                due_date: d.due_date || undefined,
                technician_id: d.technician_id ? Number(d.technician_id) : undefined,
            });
            reset();
            notify.success('Work order tersimpan');
        } catch (e) {
            setErr(apiError(e));
            notify.error('Gagal', apiError(e));
        }
    };

    const works = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold">Work Order</h1>
                <ReportExportButtons type="workorders" />
            </div>
            {err && <p className="text-sm text-destructive">{err}</p>}

            {canEdit && (
            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <SelectField
                    control={control}
                    name="asset_id"
                    options={(assetsPage?.data ?? []).map((a) => ({ value: String(a.id), label: `${a.asset_code} — ${a.name}` }))}
                    placeholder="Pilih aset"
                    ariaLabel="Aset"
                />
                <SelectField
                    control={control}
                    name="type"
                    options={WO_TYPES.map((t) => ({ value: t, label: t }))}
                    ariaLabel="Tipe"
                />
                <SelectField
                    control={control}
                    name="technician_id"
                    options={technicians.map((u) => ({ value: String(u.id), label: u.name }))}
                    placeholder="Teknisi (opsional)"
                    ariaLabel="Teknisi"
                />
                <Input placeholder="Judul" {...register('title', { required: true })} />
                <SelectField
                    control={control}
                    name="priority"
                    options={WO_PRIORITIES.map((p) => ({ value: p, label: p }))}
                    ariaLabel="Prioritas"
                />
                <Input type="date" {...register('due_date')} />
                <Button type="submit" disabled={createMut.isPending}>Buat</Button>
            </form>
            )}

            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {works.map((w) => (
                        <div key={w.id} className="rounded-lg border bg-card p-4">
                            <p className="font-medium">{w.title}</p>
                            <p className="text-sm text-muted-foreground">{w.type} · {w.status}</p>
                            {w.asset && <p className="text-xs">{w.asset.asset_code} — {w.asset.name}</p>}
                            {w.due_date && <p className="text-xs">Due: {w.due_date.slice(0, 10)}</p>}
                            {canEdit && <div className="mt-2 flex gap-2">
                                {w.status === 'Open' && (
                                    <Button variant="outline" onClick={() => updateMut.mutate({ id: w.id, status: 'Assigned' }, {
                                        onSuccess: () => notify.success('Work order di-assign'),
                                        onError: (e) => notify.error('Gagal', apiError(e)),
                                    })}>Assign</Button>
                                )}
                                {w.status === 'Assigned' && (
                                    <Button variant="outline" onClick={() => startMut.mutate(w.id, {
                                        onSuccess: () => notify.success('Work order dimulai'),
                                        onError: (e) => notify.error('Gagal', apiError(e)),
                                    })}>Mulai</Button>
                                )}
                                {w.status === 'In Progress' && (
                                    <>
                                        <Input className="w-28" type="number" min="0" placeholder="Biaya aktual" aria-label={`Biaya aktual WO ${w.id}`}
                                            value={actual[w.id]?.cost ?? ''} onChange={(e) => setActual((a) => ({ ...a, [w.id]: { ...a[w.id], cost: e.target.value } }))} />
                                        <Input className="w-20" type="number" min="0" placeholder="Jam" aria-label={`Jam aktual WO ${w.id}`}
                                            value={actual[w.id]?.hours ?? ''} onChange={(e) => setActual((a) => ({ ...a, [w.id]: { ...a[w.id], hours: e.target.value } }))} />
                                        <Button variant="outline" onClick={() => complete(w.id)}>Selesai</Button>
                                    </>
                                )}
                            </div>}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
