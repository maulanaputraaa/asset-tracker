'use client';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useAssets } from '@/hooks/useAssets';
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
};

const selectClass =
    'h-8 w-full rounded-lg border border-input bg-transparent px-2.5 text-sm text-foreground outline-none focus-visible:border-ring';

export default function WorkOrdersPage() {
    const { data: page, isLoading } = useWorkOrders({});
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const createMut = useCreateWorkOrder();
    const updateMut = useUpdateWorkOrder();
    const startMut = useStartWorkOrder();
    const completeMut = useCompleteWorkOrder();
    const { register, handleSubmit, reset } = useForm<WorkOrderForm>({
        defaultValues: { type: 'Preventive', priority: 'medium' },
    });

    const onSubmit = async (d: WorkOrderForm) => {
        await createMut.mutateAsync({
            asset_id: Number(d.asset_id),
            type: d.type,
            title: d.title,
            priority: d.priority,
            due_date: d.due_date || undefined,
        });
        reset();
    };

    const works = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Work Order</h1>

            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <select {...register('asset_id', { required: true })} className={selectClass}>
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
                            <div className="mt-2 flex gap-2">
                                {w.status === 'Open' && (
                                    <Button variant="outline" onClick={() => updateMut.mutate({ id: w.id, status: 'Assigned' })}>Assign</Button>
                                )}
                                {w.status === 'Assigned' && (
                                    <Button variant="outline" onClick={() => startMut.mutate(w.id)}>Mulai</Button>
                                )}
                                {w.status === 'In Progress' && (
                                    <Button variant="outline" onClick={() => completeMut.mutate(w.id)}>Selesai</Button>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
