import { Suspense } from 'react';
import { AuthGuard } from '@/components/layout/AuthGuard';
import { RealtimeToasts } from '@/components/layout/RealtimeToasts';

export default function ProtectedLayout({ children }: { children: React.ReactNode }) {
  // usePathname() di AuthGuard butuh Suspense agar prerender tidak diblokir.
  return (
    <Suspense>
      <RealtimeToasts />
      <AuthGuard>{children}</AuthGuard>
    </Suspense>
  );
}
