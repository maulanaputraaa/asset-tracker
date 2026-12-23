'use client';

import { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectBox } from '@/components/ui/select-field';
import api, { apiError } from '@/lib/api';
import { notify } from '@/lib/notify';
import { useAuthStore } from '@/stores/authStore';

interface Step {
    id?: number;
    step_order: number;
    approver_type: 'role' | 'user';
    approver_value: string;
}

interface Workflow {
    id: number;
    request_type: string;
    name: string;
    is_active: boolean;
    steps: Step[];
}

type FormState = { id?: number; request_type: string; name: string; is_active: boolean; steps: Step[] };

const EMPTY: FormState = {
    request_type: 'Transfer',
    name: '',
    is_active: true,
    steps: [{ step_order: 1, approver_type: 'role', approver_value: 'admin' }],
};

const ROLES = [
    { value: 'admin', label: 'admin' },
    { value: 'teknisi', label: 'teknisi' },
    { value: 'karyawan', label: 'karyawan' },
];

export default function ApprovalWorkflowsPage() {
    const qc = useQueryClient();
    const role = useAuthStore((s) => s.user?.role);
    const [form, setForm] = useState<FormState>(EMPTY);
    const [err, setErr] = useState<string | null>(null);

    const { data: users = [] } = useQuery({
        queryKey: ['users'],
        enabled: role === 'admin',
        queryFn: async () => (await api.get<{ data: { id: number; name: string }[] }>('/users?per_page=100')).data.data,
        refetchOnWindowFocus: false,
    });

    const { data: workflows = [], isLoading } = useQuery({
        queryKey: ['approval-workflows'],
        enabled: role === 'admin',
        queryFn: async () => (await api.get<Workflow[]>('/approval-workflows')).data,
        refetchOnWindowFocus: false,
    });

    if (role !== 'admin') {
        return <p className="text-sm text-muted-foreground">Hanya admin yang dapat mengatur workflow approval.</p>;
    }

    const setStep = (i: number, patch: Partial<Step>) =>
        setForm((f) => ({ ...f, steps: f.steps.map((s, idx) => (idx === i ? { ...s, ...patch } : s)) }));

    const submit = async () => {
        setErr(null);
        if (!form.name.trim()) return setErr('Nama workflow wajib diisi.');
        if (form.steps.some((s) => !s.approver_value.trim())) return setErr('Approver tiap langkah wajib diisi.');
        const payload = { ...form, steps: form.steps.map((s, i) => ({ ...s, step_order: i + 1 })) };
        try {
            if (form.id) await api.put(`/approval-workflows/${form.id}`, payload);
            else await api.post('/approval-workflows', payload);
            setForm(EMPTY);
            await qc.invalidateQueries({ queryKey: ['approval-workflows'] });
            notify.success('Workflow tersimpan');
        } catch (e) {
            setErr(apiError(e));
            notify.error('Gagal', apiError(e));
        }
    };

    const remove = async (id: number) => {
        if (!confirm('Hapus workflow ini?')) return;
        try {
            await api.delete(`/approval-workflows/${id}`);
            await qc.invalidateQueries({ queryKey: ['approval-workflows'] });
            notify.success('Workflow dihapus');
        } catch (e) {
            notify.error('Gagal', apiError(e));
        }
    };

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-semibold">Workflow Approval</h1>
                    <p className="text-sm text-muted-foreground">Atur approval berjenjang; satu workflow aktif per jenis pengajuan.</p>
                </div>
                {form.id && (
                    <Button variant="outline" onClick={() => setForm(EMPTY)}>
                        Batal Edit
                    </Button>
                )}
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div className="flex flex-col gap-3 rounded-lg border bg-card p-4">
                    <h2 className="font-medium">{form.id ? `Edit Workflow #${form.id}` : 'Workflow Baru'}</h2>
                    {err && <p className="text-sm text-destructive">{err}</p>}
                    <Input
                        placeholder="Nama workflow"
                        aria-label="Nama workflow"
                        value={form.name}
                        onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
                    />
                    <div className="grid grid-cols-2 gap-3">
                        <SelectBox
                            value={form.request_type}
                            onChange={(v) => setForm((f) => ({ ...f, request_type: v }))}
                            options={['Transfer', 'Asset', 'WorkOrder'].map((t) => ({ value: t, label: t }))}
                            ariaLabel="Jenis pengajuan"
                        />
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.is_active}
                                onChange={(e) => setForm((f) => ({ ...f, is_active: e.target.checked }))}
                            />
                            Aktif
                        </label>
                    </div>
                    {form.steps.map((s, i) => (
                        <div key={i} className="flex flex-wrap items-center gap-2">
                            <span className="w-14 text-sm text-muted-foreground">Step {i + 1}</span>
                            <SelectBox
                                value={s.approver_type}
                                onChange={(v) => setStep(i, { approver_type: v as Step['approver_type'], approver_value: v === 'role' ? 'admin' : '' })}
                                options={[{ value: 'role', label: 'Role' }, { value: 'user', label: 'User ID' }]}
                                ariaLabel={`Tipe approver step ${i + 1}`}
                            />
                            {s.approver_type === 'role' ? (
                                <SelectBox
                                    value={s.approver_value}
                                    onChange={(v) => setStep(i, { approver_value: v })}
                                    options={ROLES}
                                    ariaLabel={`Role approver step ${i + 1}`}
                                />
                            ) : (
                                <SelectBox
                                    value={s.approver_value}
                                    onChange={(v) => setStep(i, { approver_value: v })}
                                    options={users.map((u) => ({ value: String(u.id), label: `${u.name} (#${u.id})` }))}
                                    ariaLabel={`User approver step ${i + 1}`}
                                />
                            )}
                            {form.steps.length > 1 && (
                                <Button variant="outline" onClick={() => setForm((f) => ({ ...f, steps: f.steps.filter((_, idx) => idx !== i) }))}>
                                    Hapus
                                </Button>
                            )}
                        </div>
                    ))}
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" onClick={() => setForm((f) => ({ ...f, steps: [...f.steps, { step_order: f.steps.length + 1, approver_type: 'role', approver_value: 'admin' }] }))}>
                            Tambah Langkah
                        </Button>
                        <Button onClick={submit}>Simpan Workflow</Button>
                    </div>
                </div>

                <div className="flex flex-col gap-3">
                    {isLoading ? (
                        <p className="text-sm text-muted-foreground">Memuat...</p>
                    ) : workflows.length === 0 ? (
                        <p className="text-sm text-muted-foreground">Belum ada workflow.</p>
                    ) : (
                        workflows.map((w) => (
                            <div key={w.id} className="rounded-lg border bg-card p-4">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-medium">{w.name}</span>
                                    <span className="text-xs text-muted-foreground">
                                        {w.request_type} · {w.is_active ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </div>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {w.steps.map((s) => `Step ${s.step_order}: ${s.approver_type} ${s.approver_value}`).join(' → ') || 'Belum ada langkah'}
                                </p>
                                <div className="mt-2 flex gap-2">
                                    <Button variant="outline" onClick={() => setForm({ ...w, steps: w.steps.map(({ step_order, approver_type, approver_value }) => ({ step_order, approver_type, approver_value })) })}>
                                        Edit
                                    </Button>
                                    <Button variant="outline" onClick={() => remove(w.id)}>
                                        Hapus
                                    </Button>
                                </div>
                            </div>
                        ))
                    )}
                </div>
            </div>
        </div>
    );
}
