import { Suspense } from 'react';
import { AuthGuard } from '@/components/layout/AuthGuard';

export default function ProtectedLayout({ children }: { children: React.ReactNode }) {
  // usePathname() di AuthGuard butuh Suspense agar prerender tidak diblokir.
  return (
    <Suspense>
      <AuthGuard>{children}</AuthGuard>
    </Suspense>
  );
}
