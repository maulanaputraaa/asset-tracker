'use client';
import { useState } from 'react';
import { useRouter } from 'next/navigation';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import api, { apiError } from '@/lib/api';
import { notify } from '@/lib/notify';
import type { AssetListResponse } from '@/types';

// Scan QR via kamera belum ada; halaman ini jalur input manual kode aset / tempel payload QR
export default function ScanPage() {
    const router = useRouter();
    const [value, setValue] = useState('');
    const [results, setResults] = useState<AssetListResponse['data']>([]);
    const [err, setErr] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const submit = async (e: React.FormEvent) => {
        e.preventDefault();
        const q = value.trim();
        if (!q) return;
        setErr(null);
        setResults([]);
        setBusy(true);
        try {
            if (q.startsWith('aets://')) {
                const res = await api.post<{ id: number }>('/qr/resolve', { payload: q });
                notify.success('QR dikenali');
                router.push(`/assets/${res.data.id}`);
                return;
            }
            const res = await api.get<AssetListResponse>('/assets', { params: { search: q, per_page: 10 } });
            setResults(res.data.data);
            if (res.data.data.length === 0) setErr('Aset tidak ditemukan.');
        } catch (e2: unknown) {
            const m = (e2 as { response?: { data?: { message?: string } } })?.response?.data?.message;
            setErr(m ?? 'Gagal memproses QR.');
            notify.error('Gagal', apiError(e2));
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="flex flex-col gap-6">
            <h1 className="text-2xl font-semibold">Scan QR / Cari Aset</h1>
            <form onSubmit={submit} className="flex max-w-xl gap-2">
                <Input
                    placeholder="Tempel payload QR (aets://...) atau ketik kode aset"
                    value={value}
                    onChange={(e) => setValue(e.target.value)}
                    aria-label="Payload QR atau kode aset"
                />
                <Button type="submit" disabled={busy}>Cari</Button>
            </form>
            {err && <p className="text-sm text-destructive">{err}</p>}
            {results.length > 0 && (
                <div className="flex flex-col gap-2">
                    {results.map((a) => (
                        <button
                            key={a.id}
                            onClick={() => router.push(`/assets/${a.id}`)}
                            className="flex items-center justify-between rounded-lg border bg-card p-3 text-left text-sm hover:bg-muted"
                        >
                            <span className="font-mono text-xs">{a.asset_code}</span>
                            <span className="font-medium">{a.name}</span>
                            <span className="text-xs text-muted-foreground">{a.status}</span>
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
