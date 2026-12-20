'use client';
import { useQuery } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import api from '@/lib/api';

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
    const { data: approvals = [], isLoading, refetch } = useQuery({
        queryKey: ['approvals', 'pending'],
        queryFn: async () => (await api.get<ApprovalRequest[]>('/approvals/pending')).data,
        refetchOnWindowFocus: false,
    });

    const decide = async (id: number, action: 'Approve' | 'Reject') => {
        await api.post(`/approvals/${id}/decide`, { action });
        await refetch();
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Approval</h1>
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
                                {a.approvable_type.split('\\').pop()} #{a.approvable_id}
                            </p>
                            <p className="text-xs">Pemohon: {a.requester?.name ?? '-'}</p>
                            <div className="mt-2 flex gap-2">
                                <Button variant="outline" onClick={() => decide(a.id, 'Approve')}>Setujui</Button>
                                <Button variant="outline" onClick={() => decide(a.id, 'Reject')}>Tolak</Button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
