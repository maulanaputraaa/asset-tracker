'use client';
import { useQuery } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api from '@/lib/api';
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

const selectClass =
    'h-8 w-full rounded-lg border border-input bg-transparent px-2.5 text-sm text-foreground outline-none focus-visible:border-ring';

function ScanBox({ opnameId, onScanned }: { opnameId: number; onScanned: () => Promise<unknown> }) {
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const { register, handleSubmit, reset } = useForm<{ asset_uuid: string }>();

    const submit = async (d: { asset_uuid: string }) => {
        await api.post(`/stock-opnames/${opnameId}/scan`, { asset_uuid: d.asset_uuid });
        reset();
        await onScanned();
    };

    return (
        <form onSubmit={handleSubmit(submit)} className="mt-2 flex gap-2">
            <select {...register('asset_uuid', { required: true })} className={selectClass}>
                <option value="">Scan aset</option>
                {(assetsPage?.data ?? []).map((a) => (
                    <option key={a.id} value={a.uuid}>{a.asset_code} — {a.name}</option>
                ))}
            </select>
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
    const { register, handleSubmit, reset } = useForm<{ name: string; site_id: string }>();

    const onSubmit = async (d: { name: string; site_id: string }) => {
        await api.post('/stock-opnames', { name: d.name, site_id: Number(d.site_id) });
        await refetch();
        reset();
    };

    const finalize = async (id: number) => {
        if (!window.confirm('Finalisasi opname? Item yang belum discan dianggap hilang.')) return;
        try {
            await api.post(`/stock-opnames/${id}/finalize`);
        } finally {
            await refetch();
        }
    };

    const opnames = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Stock Opname</h1>

            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <Input placeholder="Nama opname" {...register('name', { required: true })} />
                <select {...register('site_id', { required: true })} className={selectClass}>
                    <option value="">Pilih site</option>
                    {sites.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
                <Button type="submit">Mulai Opname</Button>
            </form>

            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {opnames.map((o) => {
                        const scanned = (o.items ?? []).filter((i) => i.status !== 'Not Scanned').length;
                        return (
                            <div key={o.id} className="rounded-lg border bg-card p-4">
                                <div className="flex items-center justify-between">
                                    <span className="font-medium">{o.name}</span>
                                    <span className="text-sm text-muted-foreground">{o.status}</span>
                                </div>
                                <p className="text-xs text-muted-foreground">{o.site?.name ?? '-'}</p>
                                <p className="text-xs">Discan: {scanned}/{o.items?.length ?? 0}</p>
                                {o.status === 'In Progress' && (
                                    <>
                                        <ScanBox opnameId={o.id} onScanned={refetch} />
                                        <Button variant="outline" className="mt-2" onClick={() => finalize(o.id)}>Finalisasi</Button>
                                    </>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
