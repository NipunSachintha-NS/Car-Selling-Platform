'use client';

import { useCallback, useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { CreditCard, RefreshCw } from 'lucide-react';
import AdminSidebar from '@/components/AdminSidebar';
import { authFetch } from '@/lib/api';
import { formatRupees } from '@/lib/catalog';
import type { OrderStatus } from '@/lib/orders';

interface Order {
  id: number;
  order_id: string;
  vehicle_title: string;
  customer_name: string;
  email: string;
  phone: string;
  address: string;
  city: string;
  amount: string;
  status: OrderStatus['status'];
  payment_id: string | null;
  created_at: string;
}

const STATUS = {
  pending: { label: 'Waiting for payment', tone: 'bg-amber-500/10 text-amber-400' },
  paid: { label: 'Paid', tone: 'bg-emerald-500/10 text-emerald-400' },
  failed: { label: 'Failed', tone: 'bg-white/5 text-slate-400' },
  cancelled: { label: 'Cancelled', tone: 'bg-white/5 text-slate-400' },
  refund_due: { label: 'Refund needed', tone: 'bg-red-500/15 text-red-400' },
  charged_back: { label: 'Charged back', tone: 'bg-red-500/15 text-red-400' },
};

export default function AdminOrdersPage() {
  const router = useRouter();
  const [orders, setOrders] = useState<Order[]>([]);
  const [user, setUser] = useState<{ name: string; role: string } | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const res = await authFetch('/api/orders', { cache: 'no-store' });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      setOrders((await res.json()).data);
      setError('');
    } catch {
      setError('Could not load orders. Check the backend connection and refresh.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (!localStorage.getItem('admin_token')) {
      router.replace('/admin/login');
      return;
    }
    const start = window.setTimeout(() => {
      try {
        setUser(JSON.parse(localStorage.getItem('admin_user') ?? 'null'));
      } catch {
        setUser(null);
      }
      void load();
    }, 0);
    return () => window.clearTimeout(start);
  }, [load, router]);

  const logout = async () => {
    await authFetch('/api/logout', { method: 'POST' }).catch(() => undefined);
    localStorage.removeItem('admin_token');
    localStorage.removeItem('admin_user');
    router.push('/admin/login');
  };

  return (
    <div className="flex min-h-screen bg-[#070709] text-xs text-slate-200">
      <AdminSidebar active="orders" user={user} onLogout={logout} />
      <main className="flex min-w-0 flex-1 flex-col">
        <header className="flex h-14 items-center justify-between border-b border-[#1a1b22] px-8">
          <h1 className="flex items-center gap-2 font-sans text-xs font-semibold text-slate-300">
            <CreditCard className="h-3.5 w-3.5 text-slate-400" /> Card Orders
          </h1>
          <button
            type="button"
            onClick={() => void load()}
            aria-label="Refresh orders"
            className="rounded-lg bg-white/5 p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white"
          >
            <RefreshCw className={`h-3.5 w-3.5 ${loading ? 'animate-spin' : ''}`} />
          </button>
        </header>

        <div className="p-8">
          {error && (
            <p role="alert" className="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-red-300">
              {error}
            </p>
          )}
          <div className="overflow-x-auto rounded-2xl border border-[#1b1d26] bg-[#0e0f14]">
            {orders.length === 0 ? (
              <p className="py-20 text-center text-slate-500">{loading ? 'Loading orders…' : 'No card orders yet.'}</p>
            ) : (
              <table className="w-full text-left">
                <thead>
                  <tr className="border-b border-[#181920] text-[11px] font-bold text-slate-400">
                    {['Order', 'Buyer', 'Vehicle', 'Amount', 'Status'].map((h) => (
                      <th key={h} className="px-6 py-3.5">
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#181920]">
                  {orders.map((o) => (
                    <tr key={o.id}>
                      <td className="px-6 py-4">
                        <span className="block font-semibold text-white">{o.order_id}</span>
                        <span className="text-slate-500">{new Date(o.created_at).toLocaleString()}</span>
                        {o.payment_id && <span className="block text-slate-500">Payment ref {o.payment_id}</span>}
                      </td>
                      <td className="px-6 py-4">
                        <span className="block font-semibold text-white">{o.customer_name}</span>
                        <a href={`tel:${o.phone}`} className="block text-slate-400 hover:text-white">
                          {o.phone}
                        </a>
                        <a href={`mailto:${o.email}`} className="block text-slate-400 hover:text-white">
                          {o.email}
                        </a>
                        <span className="text-slate-500">
                          {o.address}, {o.city}
                        </span>
                      </td>
                      <td className="px-6 py-4">{o.vehicle_title}</td>
                      <td className="whitespace-nowrap px-6 py-4 font-semibold text-white">{formatRupees(o.amount)}</td>
                      <td className="px-6 py-4">
                        <span className={`whitespace-nowrap rounded-full px-2.5 py-1 font-semibold ${STATUS[o.status].tone}`}>
                          {STATUS[o.status].label}
                        </span>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </div>
      </main>
    </div>
  );
}
