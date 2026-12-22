'use client';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api, { apiError } from '@/lib/api';
import { notify } from '@/lib/notify';
import { useCategories, useDepartments, useVendors } from '@/hooks/useMasterData';

export default function CategoriesPage() {
    const categories = useCategories();
    const vendors = useVendors();
    const departments = useDepartments();

    const cat = useForm<{ name: string }>();
    const ven = useForm<{ name: string; contact_person?: string; phone?: string; email?: string }>();
    const dep = useForm<{ name: string; code: string }>();

    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <section className="rounded-lg border bg-card p-4">
                <h3 className="mb-2 font-semibold">Kategori Aset</h3>
                <form className="space-y-3" onSubmit={cat.handleSubmit(async (d) => {
                    try {
                        await api.post('/categories', d); cat.reset(); await categories.refetch();
                        notify.success('Kategori disimpan');
                    } catch (e) { notify.error('Gagal', apiError(e)); }
                })}>
                    <Input placeholder="Nama kategori" {...cat.register('name', { required: true })} />
                    <Button type="submit">Simpan</Button>
                </form>
                <ul className="mt-4 text-sm">
                    {(categories.data ?? []).map((c) => <li key={c.id}>{c.name}</li>)}
                </ul>
            </section>

            <section className="rounded-lg border bg-card p-4">
                <h3 className="mb-2 font-semibold">Vendor</h3>
                <form className="space-y-3" onSubmit={ven.handleSubmit(async (d) => {
                    try {
                        await api.post('/vendors', d); ven.reset(); await vendors.refetch();
                        notify.success('Vendor disimpan');
                    } catch (e) { notify.error('Gagal', apiError(e)); }
                })}>
                    <Input placeholder="Nama vendor" {...ven.register('name', { required: true })} />
                    <Input placeholder="Kontak" {...ven.register('contact_person')} />
                    <Input placeholder="Telepon" {...ven.register('phone')} />
                    <Input placeholder="Email" {...ven.register('email')} />
                    <Button type="submit">Simpan</Button>
                </form>
                <ul className="mt-4 text-sm">
                    {(vendors.data ?? []).map((v) => <li key={v.id}>{v.name}</li>)}
                </ul>
            </section>

            <section className="rounded-lg border bg-card p-4">
                <h3 className="mb-2 font-semibold">Departemen</h3>
                <form className="space-y-3" onSubmit={dep.handleSubmit(async (d) => {
                    try {
                        await api.post('/departments', d); dep.reset(); await departments.refetch();
                        notify.success('Departemen disimpan');
                    } catch (e) { notify.error('Gagal', apiError(e)); }
                })}>
                    <Input placeholder="Nama departemen" {...dep.register('name', { required: true })} />
                    <Input placeholder="Kode" {...dep.register('code', { required: true })} />
                    <Button type="submit">Simpan</Button>
                </form>
                <ul className="mt-4 text-sm">
                    {(departments.data ?? []).map((d) => <li key={d.id}>{d.name} ({d.code})</li>)}
                </ul>
            </section>
        </div>
    );
}
