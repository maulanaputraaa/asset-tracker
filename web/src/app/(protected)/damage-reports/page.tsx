'use client';
import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectBox, SelectField } from '@/components/ui/select-field';
import { notify } from '@/lib/notify';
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
    const { control, register, handleSubmit, reset } = useForm<DamageForm>();

    const onSubmit = async (d: DamageForm) => {
        try {
            await createMut.mutateAsync({
                asset_id: Number(d.asset_id),
                complaint: d.complaint,
                photo: d.photo?.[0],
            });
            notify.success('Laporan kerusakan disimpan');
            reset();
        } catch (e) {
            notify.error('Gagal', apiError(e));
        }
    };

    const [techFor, setTechFor] = useState<Record<number, string>>({});
    const [err, setErr] = useState<string | null>(null);
    const update = async (id: number, status: string, technician_id?: number) => {
        setErr(null);
        try {
            await updateMut.mutateAsync({ id, status, technician_id });
            notify.success('Status laporan diperbarui');
        } catch (e) {
            setErr(apiError(e));
            notify.error('Gagal', apiError(e));
        }
    };

    const reports = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Laporan Kerusakan</h1>

            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <SelectField
                    control={control}
                    name="asset_id"
                    options={(assetsPage?.data ?? []).map((a) => ({ value: String(a.id), label: `${a.asset_code} — ${a.name}` }))}
                    placeholder="Pilih aset"
                    ariaLabel="Aset"
                />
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
                                        <SelectBox
                                            ariaLabel={`Teknisi untuk laporan ${r.id}`}
                                            placeholder="Teknisi (opsional)"
                                            value={techFor[r.id] ?? ''}
                                            onChange={(v) => setTechFor((t) => ({ ...t, [r.id]: v }))}
                                            options={technicians.map((u) => ({ value: String(u.id), label: u.name }))}
                                            className="h-8 rounded-lg px-2"
                                        />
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
