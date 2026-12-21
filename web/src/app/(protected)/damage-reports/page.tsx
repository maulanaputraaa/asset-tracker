'use client';
import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api, { apiError } from '@/lib/api';
import { useAssets } from '@/hooks/useAssets';
import { useDamageReports, useCreateDamageReport, useUpdateDamageReport } from '@/hooks/useDamageReports';

type DamageForm = { asset_id: string; complaint: string; photo?: FileList };

// NEXT_PUBLIC_API_URL = http://host:port/api → file publik ada di http://host:port/storage/
const STORAGE_BASE = (process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api').replace(/\/api\/?$/, '');

export default function DamageReportsPage() {
    const { data: page, isLoading } = useDamageReports();
    const { data: assetsPage } = useAssets({ per_page: 100 });
    const { data: usersPage } = useQuery({
        queryKey: ['users', 'teknisi'],
        queryFn: async () => (await api.get<{ data: { id: number; name: string }[] }>('/users', {
            params: { role: 'teknisi', per_page: 100 },
        })).data,
    });
    const technicians = usersPage?.data ?? [];
    const createMut = useCreateDamageReport();
    const updateMut = useUpdateDamageReport();
    const { register, handleSubmit, reset } = useForm<DamageForm>();

    const onSubmit = async (d: DamageForm) => {
        await createMut.mutateAsync({
            asset_id: Number(d.asset_id),
            complaint: d.complaint,
            photo: d.photo?.[0],
        });
        reset();
    };

    const [techFor, setTechFor] = useState<Record<number, string>>({});
    const [err, setErr] = useState<string | null>(null);
    const update = async (id: number, status: string, technician_id?: number) => {
        setErr(null);
        try {
            await updateMut.mutateAsync({ id, status, technician_id });
        } catch (e) {
            setErr(apiError(e));
        }
    };

    const reports = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Laporan Kerusakan</h1>

            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <select {...register('asset_id', { required: true })} className="h-9 w-full rounded-md border border-input bg-card px-3 text-sm">
                    <option value="">Pilih aset</option>
                    {(assetsPage?.data ?? []).map((a) => (
                        <option key={a.id} value={a.id}>{a.asset_code} — {a.name}</option>
                    ))}
                </select>
                <Input placeholder="Keluhan kerusakan" {...register('complaint', { required: true })} />
                <Input type="file" accept="image/*" {...register('photo')} />
                <Button type="submit" disabled={createMut.isPending}>Simpan</Button>
            </form>

            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {reports.map((r) => (
                        <div key={r.id} className="rounded-lg border bg-card p-4">
                            <p className="font-medium">{r.asset ? `${r.asset.asset_code} — ${r.asset.name}` : `Aset #${r.asset_id}`}</p>
                            <p className="text-sm text-muted-foreground">{r.complaint}</p>
                            <p className="text-xs">Status: {r.status}</p>
                            {r.photo_path && (
                                <a href={`${STORAGE_BASE}/storage/${r.photo_path}`} target="_blank" rel="noreferrer" className="text-xs underline">
                                    Lihat foto
                                </a>
                            )}
                            <div className="mt-2 flex gap-2">
                                {r.status === 'Pending' && (
                                    <>
                                        <select
                                            aria-label={`Teknisi untuk laporan ${r.id}`}
                                            value={techFor[r.id] ?? ''}
                                            onChange={(e) => setTechFor((t) => ({ ...t, [r.id]: e.target.value }))}
                                            className="h-8 rounded-lg border border-input bg-transparent px-2 text-sm"
                                        >
                                            <option value="">Teknisi (opsional)</option>
                                            {technicians.map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                                        </select>
                                        <Button variant="outline" onClick={() => update(r.id, 'Triage', Number(techFor[r.id]) || undefined)}>
                                            Triage → Work Order
                                        </Button>
                                    </>
                                )}
                                {r.status === 'Triage' && (
                                    <Button variant="outline" onClick={() => update(r.id, 'Done')}>Selesai</Button>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
