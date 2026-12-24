import { afterEach, describe, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';

vi.hoisted(() => {
    if (!globalThis.localStorage) {
        const store = new Map<string, string>();
        globalThis.localStorage = {
            getItem: (k: string) => store.get(k) ?? null,
            setItem: (k: string, v: string) => void store.set(k, v),
            removeItem: (k: string) => void store.delete(k),
            clear: () => store.clear(),
            key: () => null,
            length: 0,
        } as Storage;
    }
});

vi.mock('@/lib/api', () => ({ default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() }, apiError: () => 'err' }));
vi.mock('@/lib/notify', () => ({ notify: { success: vi.fn(), error: vi.fn() } }));
vi.mock('@/stores/authStore', () => ({ useAuthStore: (sel: (s: { user: { role: string } }) => unknown) => sel({ user: { role: 'admin' } }) }));

import api from '@/lib/api';
import ApprovalWorkflowsPage from './page';

const mocked = api as unknown as {
    get: ReturnType<typeof vi.fn>;
    post: ReturnType<typeof vi.fn>;
    put: ReturnType<typeof vi.fn>;
    delete: ReturnType<typeof vi.fn>;
};

function renderPage() {
    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    return render(
        <QueryClientProvider client={qc}>
            <ApprovalWorkflowsPage />
        </QueryClientProvider>,
    );
}

describe('ApprovalWorkflowsPage', () => {
    afterEach(() => {
        cleanup();
        vi.clearAllMocks();
    });

    it('menampilkan workflow dari API dan memvalidasi nama wajib diisi', async () => {
        mocked.get.mockImplementation(async (url: string) => {
            if (url.startsWith('/users')) return { data: { data: [{ id: 7, name: 'Admin Satu' }] } };
            return {
                data: [
                    {
                        id: 3,
                        request_type: 'Transfer',
                        name: 'Transfer 2 tingkat',
                        is_active: true,
                        steps: [
                            { step_order: 1, approver_type: 'role', approver_value: 'teknisi' },
                            { step_order: 2, approver_type: 'user', approver_value: '7' },
                        ],
                    },
                ],
            };
        });
        renderPage();
        expect(await screen.findByText('Transfer 2 tingkat')).toBeTruthy();
        expect(screen.getByText('Step 1: role teknisi → Step 2: user 7')).toBeTruthy();

        fireEvent.click(screen.getByText('Simpan Workflow'));
        expect(screen.getByText('Nama workflow wajib diisi.')).toBeTruthy();
        expect(mocked.post).not.toHaveBeenCalled();
    });

    it('Simpan Workflow mengirim payload dengan step_order berurutan', async () => {
        mocked.get.mockResolvedValue({ data: [] });
        mocked.post.mockResolvedValue({ data: {} });
        renderPage();
        fireEvent.change(screen.getByLabelText('Nama workflow'), { target: { value: 'WF Baru' } });
        fireEvent.click(screen.getByText('Tambah Langkah'));
        fireEvent.click(screen.getByText('Simpan Workflow'));
        await waitFor(() => expect(mocked.post).toHaveBeenCalled());
        expect(mocked.post).toHaveBeenCalledWith('/approval-workflows', {
            request_type: 'Transfer',
            name: 'WF Baru',
            is_active: true,
            steps: [
                { step_order: 1, approver_type: 'role', approver_value: 'admin' },
                { step_order: 2, approver_type: 'role', approver_value: 'admin' },
            ],
        });
    });
});
