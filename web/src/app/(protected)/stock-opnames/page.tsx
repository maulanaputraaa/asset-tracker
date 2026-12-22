'use client';
import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectField } from '@/components/ui/select-field';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { notify } from '@/lib/notify';
import api, { apiError } from '@/lib/api';
import { opnameProgress } from '@/lib/opname';
import { useAssets } from '@/hooks/useAssets';
import { useSites } from '@/hooks/useMasterData';
import type { Paginated } from '@/types';

interface OpnameItem {
    id: number;
    asset_id?: number;
    status: string;
    expected_count: number;
    actual_count: number;
    asset?: { id: number; asset_code: string; name: string };
}

interface StockOpname {
    id: number;
    name: string;
    status: string;
    site?: { id: number; name: string };
    items?: OpnameItem[];
}

function ScanBox({ opnameId, onScanned }: { opnameId: number; onScanned: () => Promise<unknown> }) {
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const { control, handleSubmit, reset } = useForm<{ asset_uuid: string }>();

    const submit = async (d: { asset_uuid: string }) => {
        try {
            await api.post(`/stock-opnames/${opnameId}/scan`, { asset_uuid: d.asset_uuid });
            notify.success('Aset discan');
            reset();
            await onScanned();
        } catch (e) {
            notify.error('Gagal', apiError(e));
        }
    };

    return (
        <form onSubmit={handleSubmit(submit)} className="mt-2 flex gap-2">
            <SelectField
                control={control}
                name="asset_uuid"
                options={(assetsPage?.data ?? []).map((a) => ({ value: a.uuid, label: `${a.asset_code} — ${a.name}` }))}
                placeholder="Scan aset"
                ariaLabel="Aset"
            />
            <Button type="submit" variant="outline">Scan</Button>
        </form>
    );
}

export default function StockOpnamesPage() {
    const { data: page, isLoading, refetch } = useQuery({
        queryKey: ['stock-opnames'],
        queryFn: async () => (await api.get<Paginated<StockOpname>>('/stock-opnames')).data,
        refetchOnWindowFocus: false,
    });
    const { data: sites = [] } = useSites();
    const { control, register, handleSubmit, reset } = useForm<{ name: string; site_id: string }>();
    const [finalizeId, setFinalizeId] = useState<number | null>(null);
    const [finalizing, setFinalizing] = useState(false);

    const onSubmit = async (d: { name: string; site_id: string }) => {
        try {
            await api.post('/stock-opnames', { name: d.name, site_id: Number(d.site_id) });
            notify.success('Opname dibuat');
            await refetch();
            reset();
        } catch (e) {
            notify.error('Gagal', apiError(e));
        }
    };

    const doFinalize = async () => {
        if (finalizeId == null) return;
        setFinalizing(true);
        try {
            await api.post(`/stock-opnames/${finalizeId}/finalize`);
            notify.success('Opname difinalisasi');
        } catch (e) {
            notify.error('Gagal', apiError(e));
        } finally {
            setFinalizing(false);
            setFinalizeId(null);
            await refetch();
        }
    };

    const opnames = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Stock Opname</h1>

            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <Input placeholder="Nama opname" {...register('name', { required: true })} />
                <SelectField
                    control={control}
                    name="site_id"
                    options={sites.map((s) => ({ value: String(s.id), label: s.name }))}
                    placeholder="Pilih site"
                    ariaLabel="Site"
                />
                <Button type="submit">Mulai Opname</Button>
            </form>

            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {opnames.map((o) => {
                        const { scanned, total, missing } = opnameProgress(o.items);
                        return (
                            <div key={o.id} className="rounded-lg border bg-card p-4">
                                <div className="flex items-center justify-between">
                                    <span className="font-medium">{o.name}</span>
                                    <span className="text-sm text-muted-foreground">{o.status}</span>
                                </div>
                                <p className="text-xs text-muted-foreground">{o.site?.name ?? '-'}</p>
                                <p className="text-xs">
                                    Discan: {scanned}/{total}
                                    {missing > 0 && ` · ${missing} hilang`}
                                </p>
                                {o.status === 'In Progress' && (
                                    <>
                                        <ScanBox opnameId={o.id} onScanned={refetch} />
                                        <Button variant="outline" className="mt-2" onClick={() => setFinalizeId(o.id)}>Finalisasi</Button>
                                    </>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}

            <ConfirmDialog
                open={finalizeId != null}
                onOpenChange={(o) => { if (!o) setFinalizeId(null); }}
                title="Finalisasi opname?"
                description="Item yang belum discan dianggap hilang."
                confirmLabel="Finalisasi"
                pending={finalizing}
                onConfirm={doFinalize}
            />
        </div>
    );
}
