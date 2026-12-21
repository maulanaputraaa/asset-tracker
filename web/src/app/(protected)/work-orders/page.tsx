'use client';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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

const selectClass =
    'h-9 w-full rounded-md border border-input bg-card px-3 text-sm text-foreground outline-none focus-visible:border-ring';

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
        } catch (e) {
            setErr(apiError(e));
        }
    };
    const { register, handleSubmit, reset } = useForm<WorkOrderForm>({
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
        await createMut.mutateAsync({
            asset_id: Number(d.asset_id),
            type: d.type,
            title: d.title,
            priority: d.priority,
            due_date: d.due_date || undefined,
            technician_id: d.technician_id ? Number(d.technician_id) : undefined,
        });
        reset();
    };

    const works = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Work Order</h1>
            {err && <p className="text-sm text-destructive">{err}</p>}

            {canEdit && (
            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <select {...register('asset_id', { required: true })} className={selectClass} aria-label="Aset">
                    <option value="">Pilih aset</option>
                    {(assetsPage?.data ?? []).map((a) => (
                        <option key={a.id} value={a.id}>{a.asset_code} — {a.name}</option>
                    ))}
                </select>
                <select {...register('type')} className={selectClass}>
                    <option value="Preventive">Preventive</option>
                    <option value="Corrective">Corrective</option>
                    <option value="Inspection">Inspection</option>
                </select>
                <select {...register('technician_id')} className={selectClass} aria-label="Teknisi">
                    <option value="">Teknisi (opsional)</option>
                    {technicians.map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                </select>
                <Input placeholder="Judul" {...register('title', { required: true })} />
                <select {...register('priority')} className={selectClass}>
                    <option value="low">low</option>
                    <option value="medium">medium</option>
                    <option value="high">high</option>
                    <option value="urgent">urgent</option>
                </select>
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
                            {w.due_date && <p className="text-xs">Due: {w.due_date}</p>}
                            {canEdit && <div className="mt-2 flex gap-2">
                                {w.status === 'Open' && (
                                    <Button variant="outline" onClick={() => updateMut.mutate({ id: w.id, status: 'Assigned' })}>Assign</Button>
                                )}
                                {w.status === 'Assigned' && (
                                    <Button variant="outline" onClick={() => startMut.mutate(w.id)}>Mulai</Button>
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
