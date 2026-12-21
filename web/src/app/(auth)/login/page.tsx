'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import Link from 'next/link';
import { useForm } from 'react-hook-form';
import { Hexagon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import api from '@/lib/api';
import type { LoginDto, User } from '@/types';
import { useAuthStore } from '@/stores/authStore';

export default function LoginPage() {
    const router = useRouter();
    const login = useAuthStore((s) => s.login);
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(false);

    const { register, handleSubmit, formState: { errors } } = useForm<LoginDto>({
        defaultValues: { email: '', password: '' },
    });

    const onSubmit = async (data: LoginDto) => {
        setError(null);
        setLoading(true);
        try {
            const res = await api.post('/login', data);
            const { user, access_token } = res.data;
            login(user as User, access_token);
            router.replace('/dashboard');
        } catch (err: unknown) {
            const e = err as { response?: { data?: { message?: string } } };
            setError(e.response?.data?.message ?? 'Login gagal. Coba lagi.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="grid min-h-screen bg-background lg:grid-cols-[1.05fr_1fr]">
            {/* Panel kiri: identitas — hanya tampil di layar lebar */}
            <div
                className="relative hidden flex-col justify-between overflow-hidden bg-[oklch(0.205_0.008_70)] p-12 text-[oklch(0.93_0.006_85)] lg:flex"
                style={{
                    backgroundImage:
                        "linear-gradient(oklch(1 0 0 / 6%) 1px, transparent 1px), linear-gradient(90deg, oklch(1 0 0 / 6%) 1px, transparent 1px)",
                    backgroundSize: "64px 64px",
                }}
            >
                <Link href="/" className="flex items-center gap-2.5">
                    <Hexagon className="size-6 text-[oklch(0.68_0.16_48)]" strokeWidth={2.5} />
                    <span className="flex flex-col leading-none">
                        <span className="font-mono text-sm font-semibold tracking-[0.18em]">AETS</span>
                        <span className="mt-1 text-[10px] tracking-wide text-[oklch(0.93_0.006_85)]/55">
                            Asset Tracking
                        </span>
                    </span>
                </Link>

                <div>
                    <p className="font-mono text-xs tracking-[0.16em] text-[oklch(0.68_0.16_48)] uppercase">
                        Asset &amp; Equipment Tracking System
                    </p>
                    <p className="mt-5 max-w-md text-3xl leading-tight font-semibold tracking-tight text-balance">
                        Satu catatan untuk setiap aset: di mana, kondisi apa, biaya berapa.
                    </p>
                </div>

                <p className="font-mono text-[11px] text-[oklch(0.93_0.006_85)]/40">
                    Multi-tenant · QR bertanda tangan · RBAC
                </p>
            </div>

            {/* Panel kanan: form */}
            <div className="flex items-center justify-center px-6 py-12">
                <div className="w-full max-w-sm">
                    <div className="mb-8 lg:hidden">
                        <Link href="/" className="flex items-center gap-2.5">
                            <Hexagon className="size-6 text-primary" strokeWidth={2.5} />
                            <span className="font-mono text-sm font-semibold tracking-[0.18em]">AETS</span>
                        </Link>
                    </div>

                    <h1 className="text-2xl font-semibold tracking-tight">Masuk</h1>
                    <p className="mt-1.5 text-sm text-muted-foreground">
                        Gunakan akun yang diberikan admin perusahaan.
                    </p>

                    <form onSubmit={handleSubmit(onSubmit)} className="mt-8 space-y-5" noValidate>
                        <div className="space-y-2">
                            <Label htmlFor="email" className="font-mono text-[11px] tracking-wider text-muted-foreground uppercase">
                                Email
                            </Label>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="email"
                                placeholder="admin@demo.com"
                                className="h-10"
                                aria-invalid={!!errors.email}
                                {...register('email', {
                                    required: 'Email wajib diisi',
                                    pattern: { value: /\S+@\S+\.\S+/, message: 'Format email salah' },
                                })}
                            />
                            {errors.email && <p className="text-xs text-destructive">{errors.email.message}</p>}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="password" className="font-mono text-[11px] tracking-wider text-muted-foreground uppercase">
                                Password
                            </Label>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="current-password"
                                placeholder="••••••••"
                                className="h-10"
                                aria-invalid={!!errors.password}
                                {...register('password', { required: 'Password wajib diisi' })}
                            />
                            {errors.password && <p className="text-xs text-destructive">{errors.password.message}</p>}
                        </div>

                        {error && (
                            <p role="alert" className="border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive">
                                {error}
                            </p>
                        )}

                        <Button type="submit" className="h-10 w-full" disabled={loading}>
                            {loading ? 'Memproses...' : 'Masuk'}
                        </Button>
                    </form>

                    <div className="mt-8 border-t pt-4">
                        <p className="font-mono text-[11px] text-muted-foreground">Demo · admin@demo.com / password</p>
                    </div>
                </div>
            </div>
        </div>
    );
}
