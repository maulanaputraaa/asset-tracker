'use client';
import { useQuery } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api from '@/lib/api';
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

const selectClass =
    'h-8 w-full rounded-lg border border-input bg-transparent px-2.5 text-sm text-foreground outline-none focus-visible:border-ring';

export default function UsersPage() {
    const { data: page, isLoading, refetch } = useQuery({
        queryKey: ['users'],
        queryFn: async () => (await api.get<Paginated<User>>('/users')).data,
        refetchOnWindowFocus: false,
    });
    const { data: sites = [] } = useSites();
    const { register, handleSubmit, reset } = useForm<UserForm>({ defaultValues: { role: 'karyawan' } });

    const onSubmit = async (d: UserForm) => {
        await api.post('/users', { ...d, site_id: d.site_id ? Number(d.site_id) : null });
        await refetch();
        reset();
    };

    const toggleActive = async (u: User) => {
        await api.patch(`/users/${u.id}`, { is_active: !u.is_active });
        await refetch();
    };

    const remove = async (u: User) => {
        if (!window.confirm(`Hapus pengguna ${u.name}?`)) return;
        try {
            await api.delete(`/users/${u.id}`);
        } finally {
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
                <select {...register('role')} className={selectClass}>
                    <option value="admin">admin</option>
                    <option value="teknisi">teknisi</option>
                    <option value="karyawan">karyawan</option>
                </select>
                <select {...register('site_id')} className={selectClass}>
                    <option value="">Tanpa site</option>
                    {sites.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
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
                                <Button variant="outline" onClick={() => remove(u)}>Hapus</Button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
