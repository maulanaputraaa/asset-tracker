'use client';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api, { apiError } from '@/lib/api';
import { notify } from '@/lib/notify';
import { useLocations, useSites } from '@/hooks/useMasterData';

export default function LocationsPage() {
    const { data: sites = [] } = useSites();
    const [siteId, setSiteId] = useState<number | undefined>();
    const activeSite = siteId ?? sites[0]?.id;
    const { data: locations = [], refetch } = useLocations(activeSite);
    const { register, handleSubmit, reset } = useForm<{ name: string; code?: string }>();

    const onSubmit = async (data: { name: string; code?: string }) => {
        if (!activeSite) return;
        try {
            await api.post('/locations', { ...data, site_id: activeSite });
            await refetch();
            reset();
            notify.success('Lokasi ditambahkan');
        } catch (e) { notify.error('Gagal', apiError(e)); }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Lokasi</h1>
            <div className="flex flex-wrap gap-2">
                {sites.map((s) => (
                    <Button key={s.id} variant={s.id === activeSite ? 'default' : 'outline'} onClick={() => setSiteId(s.id)}>
                        {s.name}
                    </Button>
                ))}
            </div>
            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <Input placeholder="Nama lokasi" {...register('name', { required: true })} />
                <Input placeholder="Kode (opsional)" {...register('code')} />
                <Button type="submit">Tambah Lokasi</Button>
            </form>
            <ul className="text-sm">
                {locations.map((l) => <li key={l.id}>{l.name}</li>)}
            </ul>
        </div>
    );
}
