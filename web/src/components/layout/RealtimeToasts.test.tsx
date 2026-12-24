import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { render } from '@testing-library/react';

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

vi.mock('@/lib/notify', () => ({ notify: { success: vi.fn(), error: vi.fn() } }));

import { notify } from '@/lib/notify';
import { useAuthStore } from '@/stores/authStore';
import { RealtimeToasts } from './RealtimeToasts';

class FakeWebSocket {
    static instances: FakeWebSocket[] = [];
    url: string;
    onmessage: ((e: { data: string }) => void) | null = null;
    onclose: (() => void) | null = null;
    sent: string[] = [];
    close = vi.fn();
    constructor(url: string) {
        this.url = url;
        FakeWebSocket.instances.push(this);
    }
    send(d: string) {
        this.sent.push(d);
    }
}

describe('RealtimeToasts', () => {
    beforeEach(() => {
        FakeWebSocket.instances = [];
        vi.stubGlobal('WebSocket', FakeWebSocket);
        useAuthStore.setState({ token: 'tok-1' });
    });
    afterEach(() => {
        vi.unstubAllGlobals();
        useAuthStore.setState({ token: null });
        vi.restoreAllMocks();
    });

    it('tanpa token tidak membuka koneksi', () => {
        useAuthStore.setState({ token: null });
        render(<RealtimeToasts />);
        expect(FakeWebSocket.instances).toHaveLength(0);
    });

    it('subscribe kanal tenant setelah connection_established lalu tampilkan toast notifikasi', async () => {
        const fetchMock = vi.fn().mockResolvedValue({ ok: true, json: async () => ({ auth: 'sig-123' }) });
        vi.stubGlobal('fetch', fetchMock);
        render(<RealtimeToasts />);

        const ws = FakeWebSocket.instances[0];
        expect(ws.url).toContain('/app/aetslocal');
        ws.onmessage?.({ data: JSON.stringify({ event: 'pusher:connection_established', data: JSON.stringify({ socket_id: 'sock-9' }) }) });
        await vi.waitFor(() => expect(ws.sent).toHaveLength(1));
        expect(fetchMock).toHaveBeenCalledWith(
            expect.stringContaining('/broadcasting/auth'),
            expect.objectContaining({ method: 'POST', headers: expect.objectContaining({ Authorization: 'Bearer tok-1' }) }),
        );
        expect(JSON.parse(ws.sent[0])).toEqual({
            event: 'pusher:subscribe',
            data: { auth: 'sig-123', channel: 'private-tenant.1' },
        });

        ws.onmessage?.({
            data: JSON.stringify({ event: 'tenant.notification', data: JSON.stringify({ title: 'Approval', message: 'Pengajuan disetujui.' }) }),
        });
        expect(notify.success).toHaveBeenCalledWith('Approval', 'Pengajuan disetujui.');
    });
});
