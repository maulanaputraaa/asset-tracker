'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useEffect, useState } from 'react';
import { cn } from 'cn';
import {
  LayoutDashboard,
  Box,
  Warehouse,
  Tags,
  MapPin,
  Building2,
  Truck,
  Send,
  Wrench,
  ClipboardList,
  CheckCircle,
  AlertTriangle,
  Users,
  ScanLine,
  Receipt,
  Wallet,
  CalendarClock,
  ScrollText,
  Menu,
  X,
  Hexagon,
} from 'lucide-react';
import type { UserRole } from '@/types';

type NavItem = { label: string; href: string; icon: React.ReactNode; roles?: UserRole[] };

const navGroups: { label: string; items: NavItem[] }[] = [
  {
    label: 'Utama',
    items: [
      { label: 'Dashboard', href: '/dashboard', icon: <LayoutDashboard className="size-4" /> },
      { label: 'Aset', href: '/assets', icon: <Box className="size-4" /> },
      { label: 'Scan QR', href: '/scan', icon: <ScanLine className="size-4" /> },
    ],
  },
  {
    label: 'Master Data',
    items: [
      { label: 'Site / Gudang', href: '/sites', icon: <Warehouse className="size-4" /> },
      { label: 'Kategori', href: '/categories', icon: <Tags className="size-4" /> },
      { label: 'Lokasi', href: '/locations', icon: <MapPin className="size-4" /> },
      { label: 'Departemen', href: '/departments', icon: <Building2 className="size-4" /> },
      { label: 'Vendor', href: '/vendors', icon: <Truck className="size-4" /> },
      { label: 'Pengguna', href: '/users', icon: <Users className="size-4" /> },
    ],
  },
  {
    label: 'Operasional',
    items: [
      { label: 'Transfer', href: '/transfers', icon: <Send className="size-4" /> },
      { label: 'Work Order', href: '/work-orders', icon: <Wrench className="size-4" /> },
      { label: 'Laporan Kerusakan', href: '/damage-reports', icon: <AlertTriangle className="size-4" /> },
      { label: 'Stock Opname', href: '/stock-opnames', icon: <ClipboardList className="size-4" /> },
      { label: 'Approval', href: '/approvals', icon: <CheckCircle className="size-4" /> },
      { label: 'Workflow Approval', href: '/approval-workflows', icon: <CheckCircle className="size-4" />, roles: ['admin'] },
      { label: 'Biaya Aset', href: '/costs', icon: <Receipt className="size-4" /> },
      { label: 'Anggaran', href: '/budgets', icon: <Wallet className="size-4" /> },
      { label: 'Jadwal Maintenance', href: '/schedules', icon: <CalendarClock className="size-4" /> },
      { label: 'Audit Log', href: '/audit-logs', icon: <ScrollText className="size-4" /> },
    ],
  },
];

function Sidebar({ userRole }: { userRole?: UserRole }) {
  const [mobileOpen, setMobileOpen] = useState(false);
  const pathname = usePathname();

  useEffect(() => {
    if (!mobileOpen) return;
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && setMobileOpen(false);
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [mobileOpen]);

  const filtered = navGroups.map((g) => ({
    ...g,
    items: g.items.filter((item) => !item.roles || (userRole && item.roles.includes(userRole))),
  }));

  return (
    <>
      {mobileOpen && (
        <div className="fixed inset-0 z-40 bg-black/60 md:hidden" onClick={() => setMobileOpen(false)} aria-hidden />
      )}

      <button
        className="fixed top-3 left-3 z-50 rounded-md border border-sidebar-border bg-sidebar p-2 text-sidebar-foreground shadow-lg md:hidden"
        onClick={() => setMobileOpen((v) => !v)}
        aria-label={mobileOpen ? 'Tutup menu' : 'Buka menu'}
        aria-expanded={mobileOpen}
      >
        {mobileOpen ? <X className="size-4" /> : <Menu className="size-4" />}
      </button>

      <aside
        className={cn(
          'fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground transition-transform duration-200 md:static md:translate-x-0',
          mobileOpen ? 'translate-x-0' : '-translate-x-full'
        )}
      >
        <div className="flex h-16 items-center gap-2.5 border-b border-sidebar-border px-5">
          <Link href="/dashboard" className="flex items-center gap-2.5">
            <Hexagon className="size-6 text-sidebar-primary" strokeWidth={2.5} />
            <span className="flex flex-col leading-none">
              <span className="font-mono text-sm font-semibold tracking-[0.18em]">AETS</span>
              <span className="mt-1 text-[10px] tracking-wide text-sidebar-foreground/55">Asset Tracking</span>
            </span>
          </Link>
        </div>

        <nav className="flex flex-1 flex-col gap-5 overflow-y-auto px-3 py-4">
          {filtered.map((group) => (
            <div key={group.label} className="flex flex-col gap-0.5">
              <span className="px-3 pb-1.5 font-mono text-[10px] font-medium tracking-[0.14em] text-sidebar-foreground/65 uppercase">
                {group.label}
              </span>
              {group.items.map((item) => {
                const isActive = pathname === item.href || pathname.startsWith(item.href + '/');
                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    onClick={() => setMobileOpen(false)}
                    aria-current={isActive ? 'page' : undefined}
                    className={cn(
                      'flex items-center gap-2.5 rounded-md px-3 py-1.5 text-[13px] transition-colors',
                      isActive
                        ? 'bg-sidebar-primary font-medium text-sidebar-primary-foreground'
                        : 'text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground'
                    )}
                  >
                    {item.icon}
                    {item.label}
                  </Link>
                );
              })}
            </div>
          ))}
        </nav>

        <div className="border-t border-sidebar-border px-5 py-3">
          <p className="font-mono text-[10px] tracking-wide text-sidebar-foreground/55">AETS v1.3 · lokal</p>
        </div>
      </aside>
    </>
  );
}

export { Sidebar };
