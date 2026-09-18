'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { 
  LayoutDashboard,
  Car, 
  Inbox, 
  RefreshCw, 
  CheckCircle2, 
  Clock, 
  Phone, 
  Mail, 
  ExternalLink, 
  Eye, 
  Search,
  ShieldCheck,
  FileText,
  LogOut
} from 'lucide-react';
import { apiFetch, authFetch } from '@/lib/api';

interface Inquiry {
  id: number;
  vehicle_id: number | null;
  customer_name: string;
  phone_number: string;
  email: string | null;
  message: string;
  status: 'New' | 'Contacted' | 'Closed';
  created_at: string;
  vehicle?: {
    id: number;
    title: string;
    brand: string;
    model: string;
    price: number;
  } | null;
}

interface AdminUser {
  id: number;
  name: string;
  email: string;
  role: string;
}

export default function AdminInquiriesPage() {
  const router = useRouter();
  const [inquiries, setInquiries] = useState<Inquiry[]>([]);
  const [currentUser, setCurrentUser] = useState<AdminUser | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState('');
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<'All' | 'New' | 'Contacted' | 'Closed'>('All');

  const fetchInquiries = useCallback(async (silent = false) => {
    if (!silent) setLoading(true);
    try {
      const res = await authFetch('/api/inquiries', { cache: 'no-store' });
      if (!res.ok) throw new Error('Unable to load inquiries.');
      if (res.ok) {
        const json = await res.json();
        setInquiries(json.data || []);
      }
      setLoadError('');
    } catch {
      setLoadError('Could not load inquiries. Check the backend connection and try Refresh Inquiries.');
    } finally {
      setLoading(false);
    }
  }, []);

  // 1. Session Auth Verification
  useEffect(() => {
    const token = localStorage.getItem('admin_token');
    const storedUser = localStorage.getItem('admin_user');

    if (!token) {
      router.replace('/admin/login');
      return;
    }

    const sessionUpdate = window.setTimeout(() => {
      if (storedUser) {
        try {
          setCurrentUser(JSON.parse(storedUser));
        } catch (error) {
          console.error('Failed to parse user session', error);
        }
      }
      void fetchInquiries();
    }, 0);

    return () => window.clearTimeout(sessionUpdate);
  }, [fetchInquiries, router]);

  useEffect(() => {
    const refresh = () => {
      if (document.visibilityState === 'visible' && localStorage.getItem('admin_token')) {
        void fetchInquiries(true);
      }
    };
    const interval = window.setInterval(refresh, 15000);
    window.addEventListener('focus', refresh);
    return () => {
      window.clearInterval(interval);
      window.removeEventListener('focus', refresh);
    };
  }, [fetchInquiries]);

  const handleLogout = async () => {
    const token = localStorage.getItem('admin_token');
    if (token) {
      try {
        await apiFetch('/api/logout', {
          method: 'POST',
          headers: {
            Authorization: `Bearer ${token}`,
          },
        });
      } catch (err) {
        console.error('Backend logout error', err);
      }
    }

    localStorage.removeItem('admin_token');
    localStorage.removeItem('admin_user');
    router.push('/admin/login');
  };

  const handleStatusChange = async (id: number, newStatus: string) => {
    try {
      const res = await authFetch(`/api/inquiries/${id}/status`, {
        method: 'PATCH',
        body: JSON.stringify({ status: newStatus }),
      });

      if (res.ok) {
        setInquiries((prev) =>
          prev.map((item) => (item.id === id ? { ...item, status: newStatus as Inquiry['status'] } : item))
        );
      }
    } catch {
      alert('Failed to update status.');
    }
  };

  const filteredInquiries = inquiries.filter((item) => {
    const matchesFilter = statusFilter === 'All' || item.status === statusFilter;
    const matchesSearch = 
      item.customer_name.toLowerCase().includes(search.toLowerCase()) ||
      item.phone_number.includes(search) ||
      (item.vehicle?.title || '').toLowerCase().includes(search.toLowerCase());
    return matchesFilter && matchesSearch;
  });

  const countNew = inquiries.filter((i) => i.status === 'New').length;
  const countContacted = inquiries.filter((i) => i.status === 'Contacted').length;
  const countClosed = inquiries.filter((i) => i.status === 'Closed').length;

  return (
    <div className="min-h-screen bg-[#070709] text-slate-200 flex font-poppins text-xs select-none">
      
      {/* 1. Standardized ERP Sidebar */}
      <aside className="w-56 bg-[#0c0d11] border-r border-[#1a1b22] flex flex-col justify-between flex-shrink-0">
        <div>
          {/* Logo Brand Header */}
          <div className="h-14 px-4 flex items-center justify-between border-b border-[#1a1b22]">
            <Link href="/admin" className="font-playfair text-base font-black text-white tracking-wider flex items-center gap-1.5">
              <span>Auto</span><span className="text-red-600">Mart</span>
              <span className="text-[9px] font-poppins font-bold bg-[#1b1d26] text-slate-400 px-1.5 py-0.5 rounded border border-white/5">
                ERP
              </span>
            </Link>
          </div>

          <div className="p-3 space-y-5">
            {/* Core Section */}
            <div>
              <span className="text-[10px] uppercase font-bold text-slate-600 px-2 tracking-wider block mb-1">
                Main
              </span>
              <Link 
                href="/admin" 
                className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
              >
                <LayoutDashboard className="w-3.5 h-3.5" />
                <span>Dashboard</span>
              </Link>
            </div>

            {/* Dealership Operations */}
            <div>
              <span className="text-[10px] uppercase font-bold text-slate-600 px-2 tracking-wider block mb-1">
                Dealership
              </span>
              <div className="space-y-0.5">
                <Link 
                  href="/admin/vehicles" 
                  className="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <div className="flex items-center gap-2.5">
                    <Car className="w-3.5 h-3.5" />
                    <span>Manage Stock</span>
                  </div>
                </Link>

                <Link 
                  href="/admin/inquiries" 
                  className="flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-[#181a24] text-white font-semibold"
                >
                  <div className="flex items-center gap-2.5">
                    <Inbox className="w-3.5 h-3.5 text-red-500" />
                    <span>Inquiries Desk</span>
                  </div>
                  {countNew > 0 && (
                    <span className="text-[9px] font-bold bg-red-600/20 text-red-400 px-1.5 py-0.2 rounded-full">
                      {countNew}
                    </span>
                  )}
                </Link>

                <Link 
                  href="/services" 
                  target="_blank"
                  className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <ShieldCheck className="w-3.5 h-3.5" />
                  <span>Inspections &amp; RMV</span>
                </Link>
              </div>
            </div>

            {/* Public Links */}
            <div>
              <span className="text-[10px] uppercase font-bold text-slate-600 px-2 tracking-wider block mb-1">
                Quick Shortcuts
              </span>
              <div className="space-y-0.5">
                <Link 
                  href="/" 
                  target="_blank"
                  className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <Eye className="w-3.5 h-3.5" />
                  <span>Live Marketplace</span>
                </Link>
                <Link 
                  href="/inventory" 
                  target="_blank"
                  className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <Car className="w-3.5 h-3.5" />
                  <span>Public Catalog</span>
                </Link>
                <Link 
                  href="/contact" 
                  target="_blank"
                  className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <FileText className="w-3.5 h-3.5" />
                  <span>Lead Entry Form</span>
                </Link>
              </div>
            </div>
          </div>
        </div>

        {/* User Card & Logout */}
        <div className="p-3 border-t border-[#1a1b22] space-y-2">
          <div className="flex items-center gap-2.5 px-2 py-1.5 rounded-lg bg-[#14151c] border border-white/5">
            <div className="w-6 h-6 rounded-full bg-red-600 text-white font-bold flex items-center justify-center text-[10px] uppercase">
              {currentUser?.name ? currentUser.name.charAt(0) : 'A'}
            </div>
            <div className="flex-1 truncate">
              <span className="text-white block font-semibold leading-tight truncate">
                {currentUser?.name || 'Operator'}
              </span>
              <span className="text-[10px] text-slate-500 block leading-tight capitalize truncate">
                {currentUser?.role ? `${currentUser.role} Desk` : 'Duty Manager'}
              </span>
            </div>
          </div>

          <button
            onClick={handleLogout}
            className="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-slate-400 hover:text-red-400 hover:bg-white/5 transition text-[11px]"
          >
            <LogOut className="w-3.5 h-3.5" />
            <span>Sign Out</span>
          </button>
        </div>
      </aside>

      {/* 2. Main Dashboard Area */}
      <main className="flex-1 flex flex-col min-w-0 overflow-y-auto">
        
        {/* Top Header Bar */}
        <header className="h-14 px-8 border-b border-[#1a1b22] flex items-center justify-between flex-shrink-0 bg-[#070709]">
          <div className="flex items-center gap-2 text-xs font-semibold text-slate-300">
            <Inbox className="w-3.5 h-3.5 text-slate-400" />
            <span>Lead Inquiries Desk</span>
          </div>

          <button
            onClick={() => void fetchInquiries()}
            className="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-slate-400 hover:text-white transition"
            title="Refresh Inquiries"
          >
            <RefreshCw className={`w-3.5 h-3.5 ${loading ? 'animate-spin' : ''}`} />
          </button>
        </header>

        <div className="p-8 space-y-6 max-w-[1550px]">
          {loadError && <p role="alert" className="rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-red-300">{loadError}</p>}
          
          {/* 3. Metric KPI Cards */}
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Inquiries</span>
              <p className="font-playfair text-2xl font-black text-white mt-3">{inquiries.length}</p>
              <span className="text-[11px] text-slate-500 mt-1 block">All registered prospective leads</span>
            </div>

            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <span className="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">Needs Action (New)</span>
              <p className="font-playfair text-2xl font-black text-amber-400 mt-3">{countNew}</p>
              <span className="text-[11px] text-amber-400/80 flex items-center gap-1 mt-1">
                <Clock className="w-3 h-3" /> Awaiting sales team call
              </span>
            </div>

            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <span className="text-[10px] font-bold text-blue-400 uppercase tracking-wider block">In Negotiation</span>
              <p className="font-playfair text-2xl font-black text-blue-400 mt-3">{countContacted}</p>
              <span className="text-[11px] text-slate-500 mt-1 block">Customer contacted / viewing set</span>
            </div>

            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <span className="text-[10px] font-bold text-emerald-400 uppercase tracking-wider block">Resolved / Closed</span>
              <p className="font-playfair text-2xl font-black text-emerald-400 mt-3">{countClosed}</p>
              <span className="text-[11px] text-emerald-400/80 flex items-center gap-1 mt-1">
                <CheckCircle2 className="w-3 h-3" /> Deal completed or closed
              </span>
            </div>
          </div>

          {/* 4. Controls: Tabs & Search Input */}
          <div className="flex flex-col sm:flex-row items-center justify-between gap-4">
            
            {/* Status Pills */}
            <div className="flex items-center gap-2 bg-[#12151d] p-1.5 rounded-2xl border border-slate-800">
              {(['All', 'New', 'Contacted', 'Closed'] as const).map((tab) => (
                <button
                  key={tab}
                  onClick={() => setStatusFilter(tab)}
                  className={`px-4 py-1.5 rounded-xl text-xs font-semibold transition ${
                    statusFilter === tab
                      ? 'bg-red-600 text-white shadow-md'
                      : 'text-slate-400 hover:text-white'
                  }`}
                >
                  {tab}
                </button>
              ))}
            </div>

            {/* Keyword Search */}
            <div className="relative w-full sm:w-80">
              <Search className="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500" />
              <input
                type="text"
                placeholder="Search by buyer, phone, vehicle..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                className="w-full bg-[#0e0f14] border border-[#1b1d26] text-xs font-medium text-white placeholder-slate-600 pl-10 pr-4 py-2 rounded-xl focus:outline-none focus:border-red-600 transition"
              />
            </div>

          </div>

          {/* 5. Inquiries Data Table */}
          <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-2xl overflow-hidden shadow-xl">
            {loading ? (
              <div className="py-20 text-center text-slate-500 text-xs font-medium">
                Loading lead inquiries...
              </div>
            ) : filteredInquiries.length === 0 ? (
              <div className="py-20 text-center text-slate-500 text-xs font-medium">
                No inquiries found for this filter.
              </div>
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-left border-collapse">
                  <thead>
                    <tr className="border-b border-[#181920] bg-[#12131a]/60 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                      <th className="py-3.5 px-6">Buyer Details</th>
                      <th className="py-3.5 px-6">Vehicle Referenced</th>
                      <th className="py-3.5 px-6">Inquiry Note</th>
                      <th className="py-3.5 px-6">Status Pipeline</th>
                      <th className="py-3.5 px-6 text-right">Quick Reach</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-[#181920] text-xs font-normal">
                    {filteredInquiries.map((inq) => {
                      const cleanPhone = inq.phone_number.replace(/[^0-9]/g, '');
                      const waUrl = `https://wa.me/${cleanPhone}?text=${encodeURIComponent(
                        `Hello ${inq.customer_name}, this is AutoMart customer service regarding your vehicle inquiry.`
                      )}`;

                      return (
                        <tr key={inq.id} className="hover:bg-white/[0.02] transition-colors">
                          
                          {/* Buyer Name, Phone & Timestamp */}
                          <td className="py-4 px-6">
                            <span className="font-bold text-white block text-sm">{inq.customer_name}</span>
                            <div className="flex items-center gap-2.5 mt-1 text-[11px] text-slate-400">
                              <span className="flex items-center gap-1">
                                <Phone className="w-3 h-3 text-red-400" />
                                {inq.phone_number}
                              </span>
                              {inq.email && (
                                <span className="flex items-center gap-1 border-l border-slate-800 pl-2">
                                  <Mail className="w-3 h-3 text-slate-500" />
                                  {inq.email}
                                </span>
                              )}
                            </div>
                            <span className="text-[10px] text-slate-500 mt-1 block">
                              {new Date(inq.created_at).toLocaleDateString()} at {new Date(inq.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                            </span>
                          </td>

                          {/* Vehicle Information */}
                          <td className="py-4 px-6">
                            {inq.vehicle ? (
                              <div>
                                <Link
                                  href={`/vehicles/${inq.vehicle.id}`}
                                  target="_blank"
                                  className="font-bold text-slate-200 hover:text-red-400 flex items-center gap-1.5 transition leading-snug"
                                >
                                  <span>{inq.vehicle.title}</span>
                                  <ExternalLink className="w-3 h-3 text-slate-500" />
                                </Link>
                                <span className="text-[11px] font-bold text-red-500 block mt-0.5">
                                  LKR {(inq.vehicle.price / 100000).toFixed(2)} Lakhs
                                </span>
                              </div>
                            ) : (
                              <span className="text-slate-500 italic text-[11px]">General Showroom Desk</span>
                            )}
                          </td>

                          {/* Customer Message Note */}
                          <td className="py-4 px-6 max-w-xs">
                            <p className="text-slate-300 line-clamp-2 text-xs leading-relaxed">
                              {inq.message}
                            </p>
                          </td>

                          {/* Interactive Status Selector */}
                          <td className="py-4 px-6">
                            <select
                              value={inq.status}
                              onChange={(e) => void handleStatusChange(inq.id, e.target.value)}
                              className={`text-[11px] font-bold rounded-lg px-2.5 py-1 border focus:outline-none transition ${
                                inq.status === 'New'
                                  ? 'bg-amber-500/10 text-amber-400 border-amber-500/30'
                                  : inq.status === 'Contacted'
                                  ? 'bg-blue-500/10 text-blue-400 border-blue-500/30'
                                  : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'
                              }`}
                            >
                              <option value="New" className="bg-[#0e0f14] text-amber-400">New</option>
                              <option value="Contacted" className="bg-[#0e0f14] text-blue-400">Contacted</option>
                              <option value="Closed" className="bg-[#0e0f14] text-emerald-400">Closed</option>
                            </select>
                          </td>

                          {/* Action Channels */}
                          <td className="py-4 px-6 text-right">
                            <div className="flex items-center justify-end gap-2">
                              <a
                                href={waUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-[11px] font-bold transition flex items-center gap-1.5 shadow-md shadow-emerald-600/20"
                              >
                                <span>WhatsApp</span>
                              </a>
                              <a
                                href={`tel:${inq.phone_number}`}
                                className="p-1.5 bg-white/5 hover:bg-white/10 text-slate-300 rounded-lg transition"
                                title="Call"
                              >
                                <Phone className="w-3.5 h-3.5" />
                              </a>
                            </div>
                          </td>

                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            )}
          </div>

        </div>
      </main>

    </div>
  );
}
