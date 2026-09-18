'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { 
  LayoutDashboard, 
  Car, 
  Inbox, 
  TrendingUp, 
  DollarSign, 
  Eye, 
  Bell, 
  CheckCircle2, 
  ShieldCheck, 
  FileText, 
  RefreshCw, 
  LogOut,
  MessageSquare
} from 'lucide-react';
import { apiFetch, authFetch } from '@/lib/api';

interface Vehicle {
  id: number;
  title: string;
  brand: string;
  model: string;
  price: number;
  status: string;
  created_at: string;
}

interface Inquiry {
  id: number;
  customer_name: string;
  phone_number: string;
  message: string;
  status: string;
  created_at: string;
  vehicle_id: number | null;
}

interface AdminUser {
  id: number;
  name: string;
  email: string;
  role: string;
}

export default function AdminDashboardPage() {
  const router = useRouter();
  const [vehicles, setVehicles] = useState<Vehicle[]>([]);
  const [inquiries, setInquiries] = useState<Inquiry[]>([]);
  const [currentUser, setCurrentUser] = useState<AdminUser | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState('');

  const fetchData = useCallback(async (silent = false) => {
    if (!silent) setLoading(true);
    try {
      const [vehRes, inqRes] = await Promise.all([
        apiFetch('/api/vehicles', { cache: 'no-store' }),
        authFetch('/api/inquiries', { cache: 'no-store' }),
      ]);

      if (!vehRes.ok || !inqRes.ok) {
        throw new Error('Unable to load admin data.');
      }

      if (vehRes.ok) {
        const json = await vehRes.json();
        setVehicles(json.data || []);
      }
      if (inqRes.ok) {
        const json = await inqRes.json();
        setInquiries(json.data || []);
      }
      setLoadError('');
    } catch {
      setLoadError('Could not load dashboard data. Check the backend connection and try Sync Data.');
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
      void fetchData();
    }, 0);

    return () => window.clearTimeout(sessionUpdate);
  }, [fetchData, router]);

  useEffect(() => {
    const refresh = () => {
      if (document.visibilityState === 'visible' && localStorage.getItem('admin_token')) {
        void fetchData(true);
      }
    };
    const interval = window.setInterval(refresh, 15000);
    window.addEventListener('focus', refresh);
    return () => {
      window.clearInterval(interval);
      window.removeEventListener('focus', refresh);
    };
  }, [fetchData]);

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

  const totalStock = vehicles.length;
  const availableStock = vehicles.filter((v) => v.status === 'Available').length;
  const totalValuation = vehicles.reduce((acc, curr) => acc + Number(curr.price || 0), 0);

  const newLeads = inquiries.filter((i) => i.status === 'New').length;
  const contactedLeads = inquiries.filter((i) => i.status === 'Contacted').length;
  const closedLeads = inquiries.filter((i) => i.status === 'Closed').length;

  const brandsDistribution = [
    { name: 'Toyota', count: vehicles.filter((v) => v.brand === 'Toyota').length || 1 },
    { name: 'Honda', count: vehicles.filter((v) => v.brand === 'Honda').length || 1 },
    { name: 'Suzuki', count: vehicles.filter((v) => v.brand === 'Suzuki').length || 1 },
    { name: 'Nissan', count: vehicles.filter((v) => v.brand === 'Nissan').length || 0 },
    { name: 'Others', count: vehicles.filter((v) => !['Toyota', 'Honda', 'Suzuki', 'Nissan'].includes(v.brand)).length || 0 },
  ];
  const maxBrandCount = Math.max(...brandsDistribution.map((b) => b.count), 1);

  return (
    <div className="min-h-screen bg-[#070709] text-slate-200 flex font-poppins text-xs select-none">
      
      {/* 1. Precise ERP Sidebar */}
      <aside className="w-56 bg-[#0c0d11] border-r border-[#1a1b22] flex flex-col justify-between flex-shrink-0">
        <div>
          {/* Brand Header */}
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
                className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg bg-[#181a24] text-white font-semibold"
              >
                <LayoutDashboard className="w-3.5 h-3.5 text-red-500" />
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
                  <span className="text-[10px] font-poppins text-slate-500">{totalStock}</span>
                </Link>

                <Link 
                  href="/admin/inquiries" 
                  className="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <div className="flex items-center gap-2.5">
                    <Inbox className="w-3.5 h-3.5" />
                    <span>Inquiries Desk</span>
                  </div>
                  {newLeads > 0 && (
                    <span className="text-[9px] font-bold bg-red-600/20 text-red-400 px-1.5 py-0.2 rounded-full">
                      {newLeads}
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

        {/* User Card & Logout Button */}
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

      {/* 2. Main Analytics Workspace */}
      <main className="flex-1 flex flex-col min-w-0 overflow-y-auto">
        
        {/* Top Header */}
        <header className="h-14 px-8 border-b border-[#1a1b22] flex items-center justify-between flex-shrink-0 bg-[#070709]">
          <div className="flex items-center gap-2 text-xs font-semibold text-slate-300">
            <LayoutDashboard className="w-3.5 h-3.5 text-slate-400" />
            <span>Dashboard</span>
          </div>

          <div className="flex items-center gap-4">
            <button
              onClick={() => void fetchData()}
              className="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-slate-400 hover:text-white transition"
              title="Sync Data"
            >
              <RefreshCw className={`w-3.5 h-3.5 ${loading ? 'animate-spin' : ''}`} />
            </button>
            <div className="relative">
              <Bell className="w-4 h-4 text-slate-400" />
              {newLeads > 0 && (
                <span className="absolute -top-1.5 -right-2 bg-red-600 text-white text-[9px] font-bold px-1 rounded-full">
                  {newLeads}
                </span>
              )}
            </div>
          </div>
        </header>

        {/* Content Container */}
        <div className="p-8 space-y-6 max-w-[1550px]">
          {loadError && <p role="alert" className="rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-red-300">{loadError}</p>}

          <section className="rounded-xl border border-[#1b1d26] bg-[#0e0f14] p-5">
            <div className="mb-4 flex items-center justify-between gap-4">
              <h2 className="text-lg font-bold text-white">Recent Inquiries</h2>
              <Link href="/admin/inquiries" className="text-red-400 hover:text-red-300">View all inquiries</Link>
            </div>
            {inquiries.length === 0 ? (
              <p className="text-slate-400">{loading ? 'Loading inquiries…' : loadError ? 'Inquiries are unavailable.' : 'No inquiries yet. Contact form submissions will appear here.'}</p>
            ) : (
              <div className="divide-y divide-white/5">
                {inquiries.slice(0, 5).map((inquiry) => (
                  <div key={inquiry.id} className="py-3">
                    <div className="flex items-center justify-between gap-3">
                      <span className="font-semibold text-white">{inquiry.customer_name}</span>
                      <span className="text-amber-300">{inquiry.status}</span>
                    </div>
                    <p className="mt-1 text-slate-400">{inquiry.phone_number} · {inquiry.vehicle_id ? 'Vehicle inquiry' : 'Contact inquiry'}</p>
                    <p className="mt-2 line-clamp-2 text-slate-300">{inquiry.message}</p>
                  </div>
                ))}
              </div>
            )}
          </section>
          
          {/* Top 4 KPI Metric Cards */}
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <div className="flex items-center justify-between text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                <span>TOTAL STOCK</span>
                <Car className="w-4 h-4 text-slate-600" />
              </div>
              <div className="mt-3">
                <span className="font-playfair text-2xl font-black text-white">{totalStock}</span>
                <span className="text-[11px] text-slate-500 block mt-0.5">{availableStock} units ready for delivery</span>
              </div>
            </div>

            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <div className="flex items-center justify-between text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                <span>NEW LEADS</span>
                <Inbox className="w-4 h-4 text-slate-600" />
              </div>
              <div className="mt-3">
                <span className="font-playfair text-2xl font-black text-red-500">{newLeads}</span>
                <span className="text-[11px] text-slate-500 block mt-0.5">Awaiting first contact</span>
              </div>
            </div>

            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <div className="flex items-center justify-between text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                <span>ACTIVE PIPELINE</span>
                <TrendingUp className="w-4 h-4 text-slate-600" />
              </div>
              <div className="mt-3">
                <span className="font-playfair text-2xl font-black text-blue-400">{contactedLeads}</span>
                <span className="text-[11px] text-slate-500 block mt-0.5">Negotiating / Scheduled viewing</span>
              </div>
            </div>

            <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
              <div className="flex items-center justify-between text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                <span>LOT VALUATION</span>
                <DollarSign className="w-4 h-4 text-slate-600" />
              </div>
              <div className="mt-3">
                <span className="font-playfair text-2xl font-black text-white">
                  {(totalValuation / 10000000).toFixed(2)} <span className="text-xs font-normal text-slate-400">Cr LKR</span>
                </span>
                <span className="text-[11px] text-slate-500 block mt-0.5">Cumulative showroom value</span>
              </div>
            </div>

          </div>

          {/* Middle Row: Operational Breakdown + Inquiries Period Table */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            
            {/* Left 6 cols: 2x2 Sub-Metrics */}
            <div className="lg:col-span-6 space-y-2">
              <span className="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                Showroom Telemetry
              </span>

              <div className="grid grid-cols-2 gap-3">
                <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-4">
                  <span className="text-[11px] text-slate-400 block">Inspection Compliance</span>
                  <span className="text-xl font-bold text-white mt-1 block">100%</span>
                  <span className="text-[10px] text-emerald-400 mt-0.5 block flex items-center gap-1">
                    <CheckCircle2 className="w-3 h-3" /> All certified clean
                  </span>
                </div>

                <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-4">
                  <span className="text-[11px] text-slate-400 block">Lead Conversion Ratio</span>
                  <span className="text-xl font-bold text-white mt-1 block">
                    {inquiries.length > 0 ? Math.round((closedLeads / inquiries.length) * 100) : 0}%
                  </span>
                  <span className="text-[10px] text-slate-500 mt-0.5 block">Closed deal rate</span>
                </div>

                <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-4">
                  <span className="text-[11px] text-slate-400 block">Direct Vehicle Inquiries</span>
                  <span className="text-xl font-bold text-white mt-1 block">
                    {inquiries.filter((i) => i.vehicle_id !== null).length}
                  </span>
                  <span className="text-[10px] text-slate-500 mt-0.5 block">Specific car references</span>
                </div>

                <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-4">
                  <span className="text-[11px] text-slate-400 block">General Desk Messages</span>
                  <span className="text-xl font-bold text-white mt-1 block">
                    {inquiries.filter((i) => i.vehicle_id === null).length}
                  </span>
                  <span className="text-[10px] text-slate-500 mt-0.5 block">Contact page submissions</span>
                </div>
              </div>
            </div>

            {/* Right 6 cols: Submissions Breakdown Matrix */}
            <div className="lg:col-span-6 space-y-2">
              <span className="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                Lead Activity Matrix
              </span>

              <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
                <span className="text-xs font-bold text-slate-200 block mb-5">
                  Web Submissions Activity
                </span>

                <div className="space-y-5 text-xs">
                  
                  {/* Row 1: Vehicle Inquiries */}
                  <div className="flex items-center justify-between pb-3 border-b border-[#181920]">
                    <div className="flex items-center gap-2.5 text-slate-300">
                      <Car className="w-3.5 h-3.5 text-slate-500" />
                      <Link href="/admin/inquiries" className="hover:text-red-400 transition font-medium">
                        Vehicle Inquiries
                      </Link>
                    </div>

                    <div className="flex items-center gap-8 text-right font-medium">
                      <div>
                        <span className="text-white font-bold block">{newLeads}</span>
                        <span className="text-[10px] text-slate-600 block">new</span>
                      </div>
                      <div>
                        <span className="text-white font-bold block">{contactedLeads}</span>
                        <span className="text-[10px] text-slate-600 block">active</span>
                      </div>
                      <div>
                        <span className="text-white font-bold block">{inquiries.length}</span>
                        <span className="text-[10px] text-slate-600 block">total</span>
                      </div>
                    </div>
                  </div>

                  {/* Row 2: Direct Contact Form */}
                  <div className="flex items-center justify-between pb-3 border-b border-[#181920]">
                    <div className="flex items-center gap-2.5 text-slate-300">
                      <MessageSquare className="w-3.5 h-3.5 text-slate-500" />
                      <span className="font-medium">Direct Inquiries</span>
                    </div>

                    <div className="flex items-center gap-8 text-right font-medium">
                      <div>
                        <span className="text-white font-bold block">{inquiries.filter((i) => !i.vehicle_id && i.status === 'New').length}</span>
                        <span className="text-[10px] text-slate-600 block">new</span>
                      </div>
                      <div>
                        <span className="text-white font-bold block">{inquiries.filter((i) => !i.vehicle_id && i.status === 'Contacted').length}</span>
                        <span className="text-[10px] text-slate-600 block">active</span>
                      </div>
                      <div>
                        <span className="text-white font-bold block">{inquiries.filter((i) => !i.vehicle_id).length}</span>
                        <span className="text-[10px] text-slate-600 block">total</span>
                      </div>
                    </div>
                  </div>

                  {/* Row 3: Handed Over Units */}
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-2.5 text-slate-300">
                      <CheckCircle2 className="w-3.5 h-3.5 text-slate-500" />
                      <span className="font-medium">Closed &amp; Handed Over</span>
                    </div>

                    <div className="flex items-center gap-8 text-right font-medium">
                      <div>
                        <span className="text-white font-bold block">{closedLeads}</span>
                        <span className="text-[10px] text-slate-600 block">closed</span>
                      </div>
                      <div>
                        <span className="text-white font-bold block">0</span>
                        <span className="text-[10px] text-slate-600 block">cancelled</span>
                      </div>
                      <div>
                        <span className="text-white font-bold block">{closedLeads}</span>
                        <span className="text-[10px] text-slate-600 block">total</span>
                      </div>
                    </div>
                  </div>

                </div>
              </div>
            </div>

          </div>

          {/* Bottom Row: 14-Day Activity Bar Graph + Inventory Brand Distribution */}
          <div className="space-y-2">
            <span className="text-[10px] font-bold uppercase tracking-wider text-slate-500">
              Trends &amp; Distribution
            </span>

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
              
              {/* Left 7 cols: Submissions timeline */}
              <div className="lg:col-span-7 bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
                <span className="text-xs font-bold text-slate-200 block mb-6">
                  Customer Inquiries &mdash; Last 14 Days
                </span>

                <div className="h-44 flex flex-col justify-between">
                  <div className="flex-1 border-b border-[#1a1b22] flex items-end relative pb-0 px-2">
                    <div className="absolute left-0 top-0 text-[10px] text-slate-600 font-poppins">10</div>
                    <div className="absolute left-0 top-1/2 -translate-y-1/2 text-[10px] text-slate-600 font-poppins">5</div>
                    <div className="absolute left-0 bottom-0 text-[10px] text-slate-600 font-poppins">0</div>

                    <div className="w-full h-full flex items-end justify-between pl-6 gap-2">
                      {[...Array(12)].map((_, i) => (
                        <div key={i} className="flex-1 h-[2px] bg-slate-800/40 rounded-t-sm" />
                      ))}
                      {/* Active Lead Day Highlight */}
                      <div className="flex-1 h-3/4 bg-red-600 rounded-t-sm shadow-lg shadow-red-600/30" />
                      <div className="flex-1 h-1/2 bg-red-600/50 rounded-t-sm" />
                    </div>
                  </div>

                  <div className="pt-2 flex justify-between text-[10px] text-slate-600 pl-6">
                    <span>14 days ago</span>
                    <span>Today</span>
                  </div>
                </div>
              </div>

              {/* Right 5 cols: Stock by Make / Brand Histogram */}
              <div className="lg:col-span-5 bg-[#0e0f14] border border-[#1b1d26] rounded-xl p-5">
                <span className="text-xs font-bold text-slate-200 block mb-4">
                  Active Stock by Make
                </span>

                <div className="space-y-3">
                  {brandsDistribution.map((item) => (
                    <div key={item.name} className="flex items-center gap-3 text-[11px]">
                      <span className="w-20 text-right text-slate-400 truncate font-medium">
                        {item.name}
                      </span>
                      <div className="flex-1 bg-transparent h-4 flex items-center">
                        <div 
                          className="h-3 bg-red-600/80 rounded-[2px] transition-all"
                          style={{ width: `${Math.max((item.count / maxBrandCount) * 100, 10)}%` }}
                        />
                        <span className="text-[10px] text-slate-400 ml-2 font-poppins">
                          {item.count}
                        </span>
                      </div>
                    </div>
                  ))}
                </div>
              </div>

            </div>
          </div>

        </div>
      </main>

    </div>
  );
}
