'use client';

import { useEffect } from 'react';
import { notify } from '@/lib/notify';
import { useAuthStore } from '@/stores/authStore';

// URL API lengkap (termasuk /api); endpoint /broadcasting/auth ada di bawah prefix itu.
const API_URL = process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api';
const WS_URL = process.env.NEXT_PUBLIC_REVERB_WS || 'ws://127.0.0.1:8080';
const REVERB_KEY = process.env.NEXT_PUBLIC_REVERB_KEY || 'aetslocal';
// ponytail: satu tenant per build (sama seperti env web lain); ganti ke user.tenant_id kalau web multi-tenant.
const TENANT_ID = process.env.NEXT_PUBLIC_TENANT_ID || '1';

/**
 * Klien WebSocket Reverb tanpa dependency (protokol Pusher): subscribe kanal privat tenant,
 * lalu tampilkan notifikasi sebagai toast.
 */
export function RealtimeToasts() {
  const token = useAuthStore((s) => s.token);

  useEffect(() => {
    if (!token || typeof WebSocket === 'undefined') return;
    let ws: WebSocket | null = null;
    let stopped = false;
    let retry: ReturnType<typeof setTimeout> | undefined;
    const channel = `private-tenant.${TENANT_ID}`;

    const connect = () => {
      ws = new WebSocket(`${WS_URL}/app/${REVERB_KEY}?protocol=7&client=aets&version=1.0`);
      ws.onmessage = async (e) => {
        let msg: { event?: string; data?: string };
        try {
          msg = JSON.parse(e.data);
        } catch {
          return;
        }
        if (msg.event === 'pusher:connection_established') {
          const { socket_id } = JSON.parse(msg.data ?? '{}');
          const res = await fetch(`${API_URL}/broadcasting/auth`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', Authorization: `Bearer ${token}` },
            body: JSON.stringify({ socket_id, channel_name: channel }),
          });
          if (!res.ok) {
            ws?.close();
            return;
          }
          const { auth } = await res.json();
          ws?.send(JSON.stringify({ event: 'pusher:subscribe', data: { auth, channel } }));
        }
        if (msg.event === 'tenant.notification') {
          const p = JSON.parse(msg.data ?? '{}') as { title?: string; message?: string };
          if (p.title) notify.success(p.title, p.message);
        }
      };
      ws.onclose = () => {
        if (!stopped) retry = setTimeout(connect, 5000);
      };
    };

    connect();
    return () => {
      stopped = true;
      if (retry) clearTimeout(retry);
      ws?.close();
    };
  }, [token]);

  return null;
}
