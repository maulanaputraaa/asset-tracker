'use client';
import { useQuery } from '@tanstack/react-query';
import api from '@/lib/api';
import type { Paginated } from '@/types';

interface AuditLog {
    id: number;
    log_name?: string;
    description: string;
    event?: string;
    subject_type?: string;
    subject_id?: number;
    causer?: { id: number; name: string };
    properties?: { action?: string; comment?: string };
    created_at: string;
}

export default function AuditLogsPage() {
    const { data: page, isLoading } = useQuery({
        queryKey: ['audit-logs'],
        queryFn: async () => (await api.get<Paginated<AuditLog>>('/audit-logs', { params: { per_page: 50 } })).data,
        refetchOnWindowFocus: false,
    });

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Audit Log</h1>
            {isLoading ? (
                <p className="text-sm text-muted-foreground">Memuat...</p>
            ) : (page?.data ?? []).length === 0 ? (
                <p className="text-sm text-muted-foreground">Belum ada aktivitas tercatat.</p>
            ) : (
                <div className="flex flex-col gap-2">
                    {page!.data.map((l) => (
                        <div key={l.id} className="rounded-lg border bg-card p-3 text-sm">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-medium">{l.description}</span>
                                <span className="text-xs text-muted-foreground">{new Date(l.created_at).toLocaleString('id-ID')}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {l.causer?.name ?? 'sistem'}
                                {l.subject_type ? ` · ${l.subject_type.split('\\').pop()} #${l.subject_id}` : ''}
                                {l.event ? ` · ${l.event}` : ''}
                                {l.properties?.action ? ` · aksi: ${l.properties.action}` : ''}
                            </p>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
