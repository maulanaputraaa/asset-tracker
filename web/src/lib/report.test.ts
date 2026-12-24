import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('./api', () => ({ default: { post: vi.fn(), get: vi.fn() } }));

import api from './api';
import { downloadReport } from './report';

const mocked = api as unknown as { post: ReturnType<typeof vi.fn>; get: ReturnType<typeof vi.fn> };

describe('downloadReport', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        mocked.post.mockReset();
        mocked.get.mockReset();
        mocked.post.mockResolvedValue({ data: { id: 'abc', status: 'pending' } });
        URL.createObjectURL = vi.fn(() => 'blob:x');
        URL.revokeObjectURL = vi.fn();
        vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {});
    });
    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('poll sampai done lalu unduh file', async () => {
        mocked.get.mockImplementation(async (url: string) =>
            url.endsWith('/download') ? { data: new Blob(['x']) } : { data: { status: 'done' } },
        );
        const p = downloadReport('assets', 'pdf', { site_id: 1 });
        await vi.advanceTimersByTimeAsync(1000);
        await p;
        expect(mocked.post).toHaveBeenCalledWith('/reports/assets/pdf', { site_id: 1 });
        expect(mocked.get).toHaveBeenCalledWith('/reports/exports/abc/download', { responseType: 'blob' });
        expect(HTMLAnchorElement.prototype.click).toHaveBeenCalled();
        expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:x');
    });

    it('gagal setelah 60 poll bila status tidak selesai', async () => {
        mocked.get.mockResolvedValue({ data: { status: 'pending' } });
        const p = downloadReport('costs', 'excel');
        const assertion = expect(p).rejects.toThrow('belum selesai diproses');
        await vi.advanceTimersByTimeAsync(60_000);
        await assertion;
    });
});
