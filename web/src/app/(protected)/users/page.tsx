'use client';
import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectField } from '@/components/ui/select-field';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import api from '@/lib/api';
import { notify } from '@/lib/notify';
import { useSites } from '@/hooks/useMasterData';
import type { Paginated, User } from '@/types';

type UserForm = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    role: 'admin' | 'teknisi' | 'karyawan';
    site_id?: string;
    phone?: string;
};

const ROLES = ['admin', 'teknisi', 'karyawan'] as const;

const errMsg = (e: unknown) =>
    (e as { response?: { data?: { message?: string } } })?.response?.data?.message;

export default function UsersPage() {
    const { data: page, isLoading, refetch } = useQuery({
        queryKey: ['users'],
        queryFn: async () => (await api.get<Paginated<User>>('/users')).data,
        refetchOnWindowFocus: false,
    });
    const { data: sites = [] } = useSites();
    const { register, control, handleSubmit, reset } = useForm<UserForm>({ defaultValues: { role: 'karyawan' } });
    const [delUser, setDelUser] = useState<User | null>(null);
    const [deleting, setDeleting] = useState(false);

    const onSubmit = async (d: UserForm) => {
        try {
            await api.post('/users', { ...d, site_id: d.site_id ? Number(d.site_id) : null });
            notify.success('Pengguna dibuat');
            await refetch();
            reset();
        } catch (e: unknown) {
            notify.error('Gagal', errMsg(e) ?? 'Gagal membuat pengguna.');
        }
    };

    const toggleActive = async (u: User) => {
        try {
            await api.patch(`/users/${u.id}`, { is_active: !u.is_active });
            notify.success(u.is_active ? 'Pengguna dinonaktifkan' : 'Pengguna diaktifkan');
            await refetch();
        } catch (e: unknown) {
            notify.error('Gagal', errMsg(e) ?? 'Gagal mengubah status pengguna.');
        }
    };

    const remove = async () => {
        if (!delUser) return;
        setDeleting(true);
        try {
            await api.delete(`/users/${delUser.id}`);
            notify.success('Pengguna dihapus');
            setDelUser(null);
        } catch (e: unknown) {
            notify.error('Gagal', errMsg(e) ?? 'Gagal menghapus pengguna.');
        } finally {
            setDeleting(false);
            await refetch();
        }
    };

    const users = page?.data ?? [];

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Pengguna</h1>

            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <Input placeholder="Nama" {...register('name', { required: true })} />
                <Input type="email" placeholder="Email" {...register('email', { required: true })} />
                <Input type="password" placeholder="Password (min 8)" {...register('password', { required: true })} />
                <Input type="password" placeholder="Konfirmasi password" {...register('password_confirmation', { required: true })} />
                <SelectField
                    control={control}
                    name="role"
                    ariaLabel="Role"
                    options={ROLES.map((r) => ({ value: r, label: r }))}
                />
                <SelectField
                    control={control}
                    name="site_id"
                    ariaLabel="Site"
                    placeholder="Tanpa site"
                    options={sites.map((s) => ({ value: String(s.id), label: s.name }))}
                />
                <Input placeholder="Telepon (opsional)" {...register('phone')} />
                <Button type="submit">Buat Pengguna</Button>
            </form>

            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {users.map((u) => (
                        <div key={u.id} className="rounded-lg border bg-card p-4">
                            <div className="flex items-center justify-between">
                                <span className="font-medium">{u.name}</span>
                                <span className="text-sm text-muted-foreground">{u.role}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">{u.email}</p>
                            <p className="text-xs">Status: {u.is_active ? 'Aktif' : 'Nonaktif'}</p>
                            <div className="mt-2 flex gap-2">
                                <Button variant="outline" onClick={() => toggleActive(u)}>
                                    {u.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                </Button>
                                <Button variant="outline" onClick={() => setDelUser(u)}>Hapus</Button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
            <ConfirmDialog
                open={delUser !== null}
                title={delUser ? `Hapus pengguna ${delUser.name}?` : 'Hapus pengguna?'}
                pending={deleting}
                onOpenChange={(o) => { if (!o) setDelUser(null); }}
                onConfirm={remove}
            />
        </div>
    );
}
