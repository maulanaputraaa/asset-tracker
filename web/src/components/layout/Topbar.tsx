'use client';

import { usePathname } from 'next/navigation';
import { LogOut } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAuthStore } from '@/stores/authStore';
import type { User } from '@/types';

// Judul halaman dari segmen URL pertama — satu sumber, tanpa roket state global.
const TITLES: Record<string, string> = {
  dashboard: 'Dashboard',
  assets: 'Aset',
  scan: 'Scan QR',
  sites: 'Site / Gudang',
  categories: 'Kategori',
  locations: 'Lokasi',
  departments: 'Departemen',
  vendors: 'Vendor',
  users: 'Pengguna',
  transfers: 'Transfer',
  'work-orders': 'Work Order',
  'damage-reports': 'Laporan Kerusakan',
  'stock-opnames': 'Stock Opname',
  approvals: 'Approval',
  'approval-workflows': 'Workflow Approval',
  costs: 'Biaya Aset',
  budgets: 'Anggaran',
  schedules: 'Jadwal Maintenance',
  'audit-logs': 'Audit Log',
};

function Topbar({ user }: { user: User | null }) {
  const logout = useAuthStore((s) => s.logout);
  const pathname = usePathname();
  const segment = pathname.split('/').filter(Boolean)[0] ?? '';
  const title = TITLES[segment] ?? 'Dashboard';
  const initial = (user?.name ?? '?').trim().charAt(0).toUpperCase();

  return (
    <header className="flex h-16 shrink-0 items-center justify-between gap-4 border-b bg-background/85 px-4 backdrop-blur sm:px-8">
      <div className="flex items-center gap-2 pl-10 font-mono text-xs text-muted-foreground md:pl-0">
        <span>AETS</span>
        <span aria-hidden>/</span>
        <span className="text-foreground">{title}</span>
      </div>

      <div className="flex items-center gap-2 sm:gap-3">
        <div className="flex items-center gap-2.5">
          <span
            className="flex size-8 items-center justify-center rounded-full bg-foreground font-mono text-xs font-semibold text-background"
            aria-hidden
          >
            {initial}
          </span>
          <div className="hidden flex-col leading-tight sm:flex">
            <span className="text-[13px] font-medium">{user?.name ?? 'Guest'}</span>
            <span className="font-mono text-[10px] tracking-wide text-muted-foreground uppercase">
              {user?.role ?? '-'}
            </span>
          </div>
        </div>

        <Button variant="ghost" size="icon" onClick={logout} title="Keluar" aria-label="Keluar">
          <LogOut className="size-4" />
        </Button>
      </div>
    </header>
  );
}

export { Topbar };
