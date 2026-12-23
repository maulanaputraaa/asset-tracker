'use client';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { notify } from '@/lib/notify';
import { apiError } from '@/lib/api';
import { downloadReport, type ReportType } from '@/lib/report';

export function ReportExportButtons({ type, params }: { type: ReportType; params?: Record<string, unknown> }) {
    const [busy, setBusy] = useState(false);
    const run = async (fmt: 'pdf' | 'excel') => {
        setBusy(true);
        try {
            await downloadReport(type, fmt, params);
        } catch (e) {
            notify.error('Gagal', apiError(e));
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="flex flex-wrap gap-2">
            <Button variant="outline" disabled={busy} onClick={() => run('pdf')}>
                Ekspor PDF
            </Button>
            <Button variant="outline" disabled={busy} onClick={() => run('excel')}>
                Ekspor Excel
            </Button>
        </div>
    );
}
