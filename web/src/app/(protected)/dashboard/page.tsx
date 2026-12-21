'use client';

import Link from 'next/link';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { useAssets } from '@/hooks/useAssets';
import { usePendingApprovals } from '@/hooks/useMasterData';
import type { AssetStatus } from '@/types';

// Urutan tampil status di sebaran
const STATUS_ORDER: AssetStatus[] = [
    'In Use', 'Available', 'Under Maintenance', 'Registered',
    'In Transit', 'Damaged', 'Lost', 'Disposed',
];

// Warna titik status — semantik, bukan dekorasi
const statusDot: Record<AssetStatus, string> = {
    'In Use': 'bg-primary',
    'Available': 'bg-emerald-600',
    'Under Maintenance': 'bg-destructive',
    'Registered': 'bg-muted-foreground/50',
    'In Transit': 'bg-muted-foreground/50',
    'Damaged': 'bg-destructive',
    'Lost': 'bg-destructive',
    'Disposed': 'bg-muted-foreground/50',
};

// Status yang butuh tindakan operator
const ATTENTION: AssetStatus[] = ['Under Maintenance', 'Damaged', 'Lost'];

export default function DashboardPage() {
    // shortcut: sebaran & daftar dihitung dari 100 aset pertama; upgrade ke endpoint agregat bila aset > 100
    const allQ = useAssets({ per_page: 100 });
    const pendingQ = usePendingApprovals();

    const loading = allQ.isLoading;
    const assets = allQ.data?.data ?? [];
    const total = allQ.data?.total ?? 0;
    const pending = pendingQ.data?.length ?? 0;

    const count = (s: AssetStatus) => assets.filter((a) => a.status === s).length;
    const breakdown = STATUS_ORDER
        .map((s) => ({ status: s, n: count(s) }))
        .filter((r) => r.n > 0);
    const max = Math.max(1, ...breakdown.map((r) => r.n));
    const attention = assets.filter((a) => ATTENTION.includes(a.status));
    const recent = assets.slice(0, 6);

    return (
        <div className="flex flex-col gap-6">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">Dashboard</h1>
                <p className="text-sm text-muted-foreground">Ringkasan aset &amp; aktivitas tenant kamu</p>
            </div>

            {/* Hero + strip pendukung dalam satu bidang, tanpa kotak terpisah */}
            <div className="grid gap-4 lg:grid-cols-12">
                <div className="flex flex-col justify-between gap-6 rounded-md border border-primary/25 bg-primary/5 p-5 lg:col-span-5">
                    <p className="text-sm font-medium text-muted-foreground">Total aset</p>
                    {loading ? (
                        <Skeleton className="h-14 w-32" />
                    ) : (
                        <p className="font-mono text-5xl font-semibold leading-none tracking-tight text-primary">{total}</p>
                    )}
                    <p className="text-xs text-muted-foreground">
                        Seluruh site · <Link href="/assets" className="text-primary underline-offset-4 hover:underline">lihat daftar aset &rarr;</Link>
                    </p>
                </div>

                <div className="grid grid-cols-3 divide-x rounded-md border bg-card lg:col-span-7">
                    {[
                        { label: 'In Use', value: count('In Use'), hint: 'Sedang dipakai' },
                        { label: 'Under Maintenance', value: count('Under Maintenance'), hint: 'Dalam perbaikan' },
                        { label: 'Menunggu approval', value: pending, hint: 'Butuh keputusan' },
                    ].map((s) => (
                        <div key={s.label} className="flex flex-col justify-between gap-4 p-4 sm:p-5">
                            <p className="text-xs font-medium text-muted-foreground sm:text-sm">{s.label}</p>
                            {loading || (s.label === 'Menunggu approval' && pendingQ.isLoading) ? (
                                <Skeleton className="h-8 w-12" />
                            ) : (
                                <p className="font-mono text-3xl font-semibold leading-none tracking-tight">{s.value}</p>
                            )}
                            <p className="hidden text-xs text-muted-foreground sm:block">{s.hint}</p>
                        </div>
                    ))}
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-12">
                {/* Sebaran status — batang horizontal satu hue */}
                <Card className="gap-4 px-5 py-5 lg:col-span-5">
                    <p className="text-sm font-medium">Sebaran status</p>
                    {loading ? (
                        <div className="space-y-3">
                            {Array.from({ length: 4 }).map((_, i) => <Skeleton key={i} className="h-6 w-full" />)}
                        </div>
                    ) : breakdown.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">Belum ada aset terdaftar</p>
                    ) : (
                        <ul className="space-y-3">
                            {breakdown.map((r) => (
                                <li key={r.status} className="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1">
                                    <span className="flex items-center gap-2 text-sm">
                                        <span className={`size-1.5 shrink-0 rounded-full ${statusDot[r.status]}`} aria-hidden />
                                        {r.status}
                                    </span>
                                    <span className="font-mono text-sm tabular-nums text-muted-foreground">
                                        {r.n} · {total ? Math.round((r.n / total) * 100) : 0}%
                                    </span>
                                    <div className="col-span-2 h-1.5 overflow-hidden rounded-full bg-secondary">
                                        <div
                                            className="h-full rounded-full bg-primary"
                                            style={{ width: `${(r.n / max) * 100}%`, opacity: 0.35 + 0.65 * (r.n / max) }}
                                        />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>

                {/* Antrean tindakan operator */}
                <Card className="gap-4 px-5 py-5 lg:col-span-7">
                    <div className="flex items-center justify-between gap-2">
                        <p className="text-sm font-medium">Perlu perhatian</p>
                        {!loading && attention.length > 0 && (
                            <span className="font-mono text-xs text-destructive">{attention.length} aset</span>
                        )}
                    </div>
                    {loading ? (
                        <div className="space-y-2">
                            {Array.from({ length: 3 }).map((_, i) => <Skeleton key={i} className="h-9 w-full" />)}
                        </div>
                    ) : attention.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">Tidak ada aset yang perlu perhatian</p>
                    ) : (
                        <ul className="divide-y">
                            {attention.slice(0, 6).map((a) => (
                                <li key={a.id}>
                                    <Link href={`/assets/${a.id}`}
                                        className="-mx-2 flex items-center gap-3 rounded-sm px-2 py-2.5 hover:bg-muted/40">
                                        <span className={`size-1.5 shrink-0 rounded-full ${statusDot[a.status]}`} aria-hidden />
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-sm font-medium">{a.name}</span>
                                            <span className="block truncate font-mono text-xs text-muted-foreground">
                                                {a.asset_code}{a.site?.name ? ` · ${a.site.name}` : ''}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-xs text-muted-foreground">{a.status}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>

            <Card className="gap-2 px-5 py-5">
                <div className="flex items-center justify-between gap-2">
                    <p className="text-sm font-medium">Aset terbaru</p>
                    <Link href="/assets" className="text-sm text-primary underline-offset-4 hover:underline">Semua aset &rarr;</Link>
                </div>
                {loading ? (
                    <div className="space-y-2">
                        {Array.from({ length: 4 }).map((_, i) => <Skeleton key={i} className="h-8 w-full" />)}
                    </div>
                ) : recent.length === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">Belum ada aset — mulai dengan mendaftarkan aset pertama.</p>
                ) : (
                    <ul className="divide-y">
                        {recent.map((a) => (
                            <li key={a.id}>
                                <Link href={`/assets/${a.id}`} className="-mx-2 flex flex-wrap items-baseline gap-x-3 gap-y-0.5 rounded-sm px-2 py-2 hover:bg-muted/40">
                                    <span className="font-mono text-xs text-muted-foreground">{a.asset_code}</span>
                                    <span className="min-w-0 flex-1 truncate text-sm">{a.name}</span>
                                    <span className="text-xs text-muted-foreground">{a.category?.name ?? '-'}</span>
                                    <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                        <span className={`size-1.5 rounded-full ${statusDot[a.status]}`} aria-hidden />
                                        {a.status}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </Card>
        </div>
    );
}
