'use client';
import { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api, { apiError } from '@/lib/api';
import { notify } from '@/lib/notify';
import { useAuthStore } from '@/stores/authStore';

interface ApprovalRequest {
    id: number;
    status: string;
    current_step: number;
    approvable_type: string;
    approvable_id: number;
    requester?: { id: number; name: string };
    created_at: string;
}

export default function ApprovalsPage() {
    const qc = useQueryClient();
    const [comments, setComments] = useState<Record<number, string>>({});
    const [err, setErr] = useState<string | null>(null);
    // Endpoint decide hanya untuk admin/teknisi; sembunyikan tombol untuk karyawan
    const role = useAuthStore((s) => s.user?.role);
    const canDecide = role === 'admin' || role === 'teknisi';

    const { data: approvals = [], isLoading } = useQuery({
        queryKey: ['approvals', 'pending'],
        queryFn: async () => (await api.get<ApprovalRequest[]>('/approvals/pending')).data,
        refetchOnWindowFocus: false,
    });

    const decide = async (id: number, action: 'Approve' | 'Reject' | 'RequestChanges') => {
        setErr(null);
        try {
            await api.post(`/approvals/${id}/decide`, { action, comment: comments[id] || undefined });
            setComments((c) => ({ ...c, [id]: '' }));
            await qc.invalidateQueries({ queryKey: ['approvals'] });
            notify.success(action === 'Approve' ? 'Permintaan disetujui' : action === 'Reject' ? 'Permintaan ditolak' : 'Perubahan diminta');
        } catch (e) {
            setErr(apiError(e));
            notify.error('Gagal', apiError(e));
        }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Approval</h1>
            {err && <p className="text-sm text-destructive">{err}</p>}
            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : approvals.length === 0 ? (
                <p className="text-sm text-muted-foreground">Tidak ada approval pending.</p>
            ) : (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {approvals.map((a) => (
                        <div key={a.id} className="rounded-lg border bg-card p-4">
                            <div className="flex items-center justify-between">
                                <span className="font-medium">Request #{a.id}</span>
                                <span className="text-sm text-muted-foreground">{a.status}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {a.approvable_type.split('\\').pop()} #{a.approvable_id} · langkah {a.current_step}
                            </p>
                            <p className="text-xs">Pemohon: {a.requester?.name ?? '-'}</p>
                            {canDecide && (
                                <>
                                    <Input
                                        className="mt-2"
                                        placeholder="Komentar (opsional)"
                                        aria-label={`Komentar untuk request ${a.id}`}
                                        value={comments[a.id] ?? ''}
                                        onChange={(e) => setComments((c) => ({ ...c, [a.id]: e.target.value }))}
                                    />
                                    <div className="mt-2 flex flex-wrap gap-2">
                                        <Button variant="outline" onClick={() => decide(a.id, 'Approve')}>Setujui</Button>
                                        <Button variant="outline" onClick={() => decide(a.id, 'Reject')}>Tolak</Button>
                                        <Button variant="outline" onClick={() => decide(a.id, 'RequestChanges')}>Minta Perubahan</Button>
                                    </div>
                                </>
                            )}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
