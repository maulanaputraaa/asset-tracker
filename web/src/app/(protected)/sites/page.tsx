'use client';
import { useQuery } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api, { apiError } from '@/lib/api';
import { notify } from '@/lib/notify';
import type { Site } from '@/types';

export default function SitesPage() {
    const { data: sites = [], isLoading, refetch } = useQuery({
        queryKey: ['sites'],
        queryFn: async () => (await api.get<Site[]>('/sites')).data,
        refetchOnWindowFocus: false,
    });
    const { register, handleSubmit, reset } = useForm<{ name: string; code: string; address?: string }>();

    const onSubmit = async (data: { name: string; code: string; address?: string }) => {
        try {
            await api.post('/sites', data);
            await refetch();
            reset();
            notify.success('Site dibuat');
        } catch (e) { notify.error('Gagal', apiError(e)); }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Site / Gudang</h1>
            <form onSubmit={handleSubmit(onSubmit)} className="max-w-lg space-y-4 rounded-lg border bg-card p-4">
                <Input placeholder="Nama site" {...register('name', { required: true })} />
                <Input placeholder="Kode site (SITE-XXX)" {...register('code', { required: true })} />
                <Input placeholder="Alamat" {...register('address')} />
                <Button type="submit" className="w-full">Buat Site</Button>
            </form>
            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {sites.map((s) => (
                        <div key={s.id} className="rounded-lg border bg-card p-4">
                            <div className="flex items-center justify-between">
                                <span className="font-medium">{s.name}</span>
                                <span className="text-sm text-muted-foreground">{s.code}</span>
                            </div>
                            {s.address && <p className="text-xs text-muted-foreground">{s.address}</p>}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
