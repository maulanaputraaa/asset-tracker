'use client';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { apiError } from '@/lib/api';
import { useAssets } from '@/hooks/useAssets';
import { useSites, useLocations } from '@/hooks/useMasterData';
import {
    useTransfers, useCreateTransfer, useUpdateTransfer,
    useDispatchTransfer, useReceiveTransfer,
} from '@/hooks/useTransfers';

type TransferForm = {
    asset_id: string;
    from_site_id: string;
    to_site_id: string;
    to_location_id?: string;
    reason?: string;
};

const selectClass =
    'h-9 w-full rounded-md border border-input bg-card px-3 text-sm text-foreground outline-none focus-visible:border-ring';

export default function TransfersPage() {
    const { data: page, isLoading } = useTransfers({});
    const { data: sites = [] } = useSites();
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const createMut = useCreateTransfer();
    const updateMut = useUpdateTransfer();
    const dispatchMut = useDispatchTransfer();
    const receiveMut = useReceiveTransfer();
    const { register, handleSubmit, reset, watch } = useForm<TransferForm>();
    const [err, setErr] = useState<string | null>(null);
    const toSiteId = watch('to_site_id');
    const { data: destLocations = [] } = useLocations(toSiteId ? Number(toSiteId) : undefined);

    const run = async (p: Promise<unknown>) => {
        setErr(null);
        try {
            await p;
        } catch (e) {
            setErr(apiError(e));
        }
    };

    const onSubmit = (d: TransferForm) => run(createMut.mutateAsync({
        asset_ids: [Number(d.asset_id)],
        from_site_id: Number(d.from_site_id),
        to_site_id: Number(d.to_site_id),
        to_location_id: d.to_location_id ? Number(d.to_location_id) : undefined,
        reason: d.reason ?? '',
    }).then(() => reset()));

    const transfers = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Transfer Aset</h1>

            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <select {...register('asset_id', { required: true })} className={selectClass}>
                    <option value="">Pilih aset</option>
                    {(assetsPage?.data ?? []).map((a) => (
                        <option key={a.id} value={a.id}>{a.asset_code} — {a.name}</option>
                    ))}
                </select>
                <select {...register('from_site_id', { required: true })} className={selectClass}>
                    <option value="">Site asal</option>
                    {sites.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
                <select {...register('to_site_id', { required: true })} className={selectClass}>
                    <option value="">Site tujuan</option>
                    {sites.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
                <select {...register('to_location_id')} className={selectClass} aria-label="Lokasi tujuan">
                    <option value="">Lokasi tujuan (opsional)</option>
                    {destLocations.map((l) => <option key={l.id} value={l.id}>{l.name}</option>)}
                </select>
                <Input placeholder="Alasan transfer" {...register('reason')} />
                <Button type="submit" disabled={createMut.isPending}>Buat Draft</Button>
                {err && <p className="text-sm text-destructive">{err}</p>}
            </form>

            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {transfers.map((t) => (
                        <div key={t.id} className="rounded-lg border bg-card p-4">
                            <div className="flex items-center justify-between">
                                <span className="font-medium">Transfer #{t.id}</span>
                                <span className="text-sm text-muted-foreground">{t.status}</span>
                            </div>
                            <p className="mt-1 text-xs text-muted-foreground">{t.reason || '-'}</p>
                            <div className="mt-2 flex gap-2">
                                {t.status === 'Draft' && (
                                    <Button variant="outline" onClick={() => run(updateMut.mutateAsync({ id: t.id, status: 'Approved' }))}>Setujui</Button>
                                )}
                                {t.status === 'Approved' && (
                                    <Button variant="outline" onClick={() => run(dispatchMut.mutateAsync(t.id))}>Dispatch</Button>
                                )}
                                {t.status === 'In Transit' && (
                                    <Button variant="outline" onClick={() => run(receiveMut.mutateAsync(t.id))}>Receive</Button>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
