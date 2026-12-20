'use client';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api from '@/lib/api';
import { useVendors } from '@/hooks/useMasterData';

type VendorForm = {
    name: string;
    contact_person?: string;
    phone?: string;
    email?: string;
    address?: string;
};

export default function VendorsPage() {
    const { data: vendors = [], isLoading, refetch } = useVendors();
    const { register, handleSubmit, reset } = useForm<VendorForm>();

    const onSubmit = async (d: VendorForm) => {
        await api.post('/vendors', d);
        await refetch();
        reset();
    };

    const remove = async (id: number) => {
        if (!window.confirm('Hapus vendor?')) return;
        try {
            await api.delete(`/vendors/${id}`);
        } finally {
            await refetch();
        }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Vendor</h1>
            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <Input placeholder="Nama vendor" {...register('name', { required: true })} />
                <Input placeholder="Kontak" {...register('contact_person')} />
                <Input placeholder="Telepon" {...register('phone')} />
                <Input placeholder="Email" {...register('email')} />
                <Input placeholder="Alamat" {...register('address')} />
                <Button type="submit">Simpan</Button>
            </form>
            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {vendors.map((v) => (
                        <div key={v.id} className="rounded-lg border bg-card p-4">
                            <p className="font-medium">{v.name}</p>
                            {v.contact_person && <p className="text-xs text-muted-foreground">Kontak: {v.contact_person}</p>}
                            {v.phone && <p className="text-xs text-muted-foreground">{v.phone}</p>}
                            {v.email && <p className="text-xs text-muted-foreground">{v.email}</p>}
                            <Button variant="outline" className="mt-2" onClick={() => remove(v.id)}>Hapus</Button>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
