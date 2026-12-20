'use client';
import { useForm } from 'react-hook-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api from '@/lib/api';
import { useDepartments } from '@/hooks/useMasterData';

export default function DepartmentsPage() {
    const { data: departments = [], refetch } = useDepartments();
    const { register, handleSubmit, reset } = useForm<{ name: string; code: string }>();

    const onSubmit = async (data: { name: string; code: string }) => {
        await api.post('/departments', data);
        await refetch();
        reset();
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Departemen</h1>
            <form onSubmit={handleSubmit(onSubmit)} className="max-w-md space-y-3 rounded-lg border bg-card p-4">
                <Input placeholder="Nama departemen" {...register('name', { required: true })} />
                <Input placeholder="Kode" {...register('code', { required: true })} />
                <Button type="submit">Simpan</Button>
            </form>
            <ul className="text-sm">
                {departments.map((d) => <li key={d.id}>{d.name} ({d.code})</li>)}
            </ul>
        </div>
    );
}
