import { afterEach, describe, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';

vi.mock('@/lib/report', () => ({ downloadReport: vi.fn() }));
vi.mock('@/lib/notify', () => ({ notify: { error: vi.fn(), success: vi.fn() } }));
vi.mock('@/lib/api', () => ({ apiError: (e: unknown) => (e as Error).message }));

import { downloadReport } from '@/lib/report';
import { notify } from '@/lib/notify';
import { ReportExportButtons } from './ReportExportButtons';

const mocked = downloadReport as unknown as ReturnType<typeof vi.fn>;

describe('ReportExportButtons', () => {
    afterEach(() => {
        cleanup();
        vi.clearAllMocks();
    });

    it('klik Ekspor PDF memanggil downloadReport dengan tipe, format, dan params', async () => {
        mocked.mockResolvedValue(undefined);
        render(<ReportExportButtons type="costs" params={{ site_id: 2 }} />);
        fireEvent.click(screen.getByText('Ekspor PDF'));
        await waitFor(() => expect(mocked).toHaveBeenCalledWith('costs', 'pdf', { site_id: 2 }));
    });

    it('klik Ekspor Excel dan gagal menampilkan notify.error', async () => {
        mocked.mockRejectedValue(new Error('Laporan belum selesai diproses.'));
        render(<ReportExportButtons type="assets" />);
        fireEvent.click(screen.getByText('Ekspor Excel'));
        await waitFor(() => expect(notify.error).toHaveBeenCalled());
        expect(mocked).toHaveBeenCalledWith('assets', 'excel', undefined);
    });
});
