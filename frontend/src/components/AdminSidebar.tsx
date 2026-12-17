'use client';

import type { ReactNode } from 'react';
import Link from 'next/link';
import { Car, CreditCard, Inbox, LayoutDashboard, LogOut, type LucideIcon } from 'lucide-react';

type Section = 'dashboard' | 'vehicles' | 'inquiries' | 'orders';

interface Props {
  active: Section;
  user?: { name: string; role: string } | null;
  stockCount?: number;
  newLeads?: number;
  onLogout: () => void;
}

export default function AdminSidebar({ active, user, stockCount, newLeads = 0, onLogout }: Props) {
  const item = (section: Section, href: string, label: string, Icon: LucideIcon, badge?: ReactNode) => (
    <Link
      href={href}
      aria-current={active === section ? 'page' : undefined}
      className={`flex items-center justify-between rounded-lg px-2.5 py-1.5 transition ${
        active === section ? 'bg-[#181a24] font-semibold text-white' : 'text-slate-400 hover:bg-white/5 hover:text-slate-200'
      }`}
    >
      <span className="flex items-center gap-2.5">
        <Icon className={`h-3.5 w-3.5 ${active === section ? 'text-red-500' : ''}`} />
        {label}
      </span>
      {badge}
    </Link>
  );
  const heading = 'mb-1 block px-2 text-[10px] font-bold uppercase tracking-wider text-slate-500';

  return (
    <aside className="flex w-56 flex-shrink-0 flex-col justify-between border-r border-[#1a1b22] bg-[#0c0d11]">
      <div>
        <div className="flex h-14 items-center border-b border-[#1a1b22] px-4">
          <Link href="/admin" className="flex items-center gap-1.5 font-display text-base font-black tracking-wider text-white">
            <span>Auto</span>
            <span className="text-red-500">Mart</span>
            <span className="rounded border border-white/5 bg-[#1b1d26] px-1.5 py-0.5 font-sans text-[9px] font-bold text-slate-400">ERP</span>
          </Link>
        </div>

        <nav className="space-y-5 p-3">
          <div>
            <span className={heading}>Main</span>
            {item('dashboard', '/admin', 'Dashboard', LayoutDashboard)}
          </div>
          <div className="space-y-0.5">
            <span className={heading}>Dealership</span>
            {item(
              'vehicles',
              '/admin/vehicles',
              'Manage Stock',
              Car,
              stockCount !== undefined && <span className="text-[10px] text-slate-500">{stockCount}</span>,
            )}
            {item(
              'inquiries',
              '/admin/inquiries',
              'Inquiries Desk',
              Inbox,
              newLeads > 0 && <span className="rounded-full bg-red-600/20 px-1.5 text-[9px] font-bold text-red-400">{newLeads}</span>,
            )}
            {item('orders', '/admin/orders', 'Card Orders', CreditCard)}
          </div>
        </nav>
      </div>

      <div className="space-y-2 border-t border-[#1a1b22] p-3">
        {user && (
          <div className="flex items-center gap-2.5 rounded-lg border border-white/5 bg-[#14151c] px-2 py-1.5">
            <div className="flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-[10px] font-bold uppercase text-white">
              {user.name.charAt(0)}
            </div>
            <div className="flex-1 truncate">
              <span className="block truncate font-semibold leading-tight text-white">{user.name}</span>
              <span className="block truncate text-[10px] capitalize leading-tight text-slate-500">{user.role} Desk</span>
            </div>
          </div>
        )}
        <button
          type="button"
          onClick={onLogout}
          className="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-[11px] text-slate-400 transition hover:bg-white/5 hover:text-red-400"
        >
          <LogOut className="h-3.5 w-3.5" /> Sign Out
        </button>
      </div>
    </aside>
  );
}
