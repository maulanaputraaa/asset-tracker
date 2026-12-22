'use client';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import api, { apiError } from '@/lib/api';
import { notify } from '@/lib/notify';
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
    const [delId, setDelId] = useState<number | null>(null);
    const [deleting, setDeleting] = useState(false);

    const onSubmit = async (d: VendorForm) => {
        try {
            await api.post('/vendors', d);
            await refetch();
            reset();
            notify.success('Vendor tersimpan');
        } catch (e) {
            notify.error('Gagal', apiError(e));
        }
    };

    const confirmRemove = async () => {
        if (delId == null) return;
        setDeleting(true);
        try {
            await api.delete(`/vendors/${delId}`);
            notify.success('Vendor dihapus');
        } catch (e) {
            notify.error('Gagal', apiError(e));
        } finally {
            await refetch();
            setDeleting(false);
            setDelId(null);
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
                            <Button variant="outline" className="mt-2" onClick={() => setDelId(v.id)}>Hapus</Button>
                        </div>
                    ))}
                </div>
            )}
            <ConfirmDialog
                open={delId != null}
                title="Hapus vendor?"
                confirmLabel="Hapus"
                pending={deleting}
                onConfirm={confirmRemove}
                onOpenChange={(o) => { if (!o) setDelId(null); }}
            />
        </div>
    );
}
