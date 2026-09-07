'use client';

import { useState, useEffect } from 'react';
import Link from 'next/link';
import { 
  Car, 
  Inbox, 
  RefreshCw, 
  CheckCircle2, 
  Clock, 
  Phone, 
  Mail, 
  ExternalLink, 
  MessageSquareQuote,
  Eye,
  Search,
  Filter
} from 'lucide-react';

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

export default function AdminInquiriesPage() {
  const [inquiries, setInquiries] = useState<Inquiry[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<'All' | 'New' | 'Contacted' | 'Closed'>('All');

  const fetchInquiries = async () => {
    setLoading(true);
    try {
      const res = await fetch('http://127.0.0.1:8000/api/inquiries', { cache: 'no-store' });
      if (res.ok) {
        const json = await res.json();
        setInquiries(json.data || []);
      }
    } catch (err) {
      console.error('Failed to load inquiries:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchInquiries();
  }, []);

  const handleStatusChange = async (id: number, newStatus: string) => {
    try {
      const res = await fetch(`http://127.0.0.1:8000/api/inquiries/${id}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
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
    <div className="min-h-screen bg-[#0d0f14] text-slate-100 flex font-poppins">
      
      {/* 1. Left Sidebar Navigation */}
      <aside className="w-64 bg-[#12151d] border-r border-slate-800/80 flex flex-col justify-between hidden md:flex">
        <div>
          {/* Logo Brand Header */}
          <div className="p-6 border-b border-slate-800/80">
            <Link href="/admin" className="flex items-center gap-2">
              <span className="font-playfair text-2xl font-black text-white tracking-tight">
                Auto<span className="text-red-500">Mart</span>
              </span>
              <span className="text-[10px] font-bold uppercase tracking-widest text-slate-400 bg-slate-800/60 px-2 py-0.5 rounded-md">
                Admin
              </span>
            </Link>
          </div>

          {/* Navigation Items */}
          <nav className="p-4 space-y-1.5">
            <Link
              href="/admin"
              className="w-full flex items-center gap-3 px-4 py-3 rounded-2xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-white/5 transition-all"
            >
              <Car className="w-4 h-4" />
              <span>Fleet Inventory</span>
            </Link>

            <button
              className="w-full flex items-center justify-between px-4 py-3 rounded-2xl text-xs font-semibold bg-red-600 text-white shadow-lg shadow-red-600/20"
            >
              <div className="flex items-center gap-3">
                <Inbox className="w-4 h-4" />
                <span>Lead Inquiries</span>
              </div>
              {countNew > 0 && (
                <span className="px-2 py-0.5 rounded-full bg-white/20 text-white text-[10px] font-bold">
                  {countNew}
                </span>
              )}
            </button>

            <Link
              href="/"
              target="_blank"
              className="w-full flex items-center gap-3 px-4 py-3 rounded-2xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-white/5 transition-all"
            >
              <Eye className="w-4 h-4" />
              <span>Live Website</span>
            </Link>
          </nav>
        </div>

        {/* Operational Desk Info */}
        <div className="p-4 border-t border-slate-800/80">
          <div className="p-3 bg-white/5 rounded-2xl">
            <span className="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Operational Desk</span>
            <p className="text-xs font-bold text-white mt-0.5">Customer Support Dispatch</p>
          </div>
        </div>
      </aside>

      {/* 2. Main Dashboard Area */}
      <main className="flex-1 flex flex-col min-w-0 overflow-y-auto">
        
        {/* Top Header Bar */}
        <header className="h-20 bg-[#12151d]/90 backdrop-blur-md border-b border-slate-800/80 px-6 sm:px-10 flex items-center justify-between sticky top-0 z-20">
          <div>
            <h1 className="font-playfair text-xl font-bold text-white tracking-wide">
              Lead Inquiries Management
            </h1>
            <p className="text-[11px] text-slate-400">Review buyer inspection bookings, questions, and conversion pipelines</p>
          </div>

          <button
            onClick={fetchInquiries}
            className="p-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 transition"
            title="Refresh Inquiries"
          >
            <RefreshCw className={`w-4 h-4 ${loading ? 'animate-spin' : ''}`} />
          </button>
        </header>

        <div className="p-6 sm:p-10 space-y-8">
          
          {/* 3. Metric KPI Cards */}
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div className="bg-[#151822] border border-slate-800/80 rounded-3xl p-6 shadow-sm">
              <span className="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Total Inquiries</span>
              <p className="font-playfair text-3xl font-black text-white mt-3">{inquiries.length}</p>
              <span className="text-[10px] text-slate-400 mt-1 block">All registered prospective leads</span>
            </div>

            <div className="bg-[#151822] border border-slate-800/80 rounded-3xl p-6 shadow-sm">
              <span className="text-[11px] font-semibold text-amber-400 uppercase tracking-wider block">Needs Action (New)</span>
              <p className="font-playfair text-3xl font-black text-amber-400 mt-3">{countNew}</p>
              <span className="text-[10px] text-amber-400/80 flex items-center gap-1 mt-1">
                <Clock className="w-3 h-3" /> Awaiting sales team call
              </span>
            </div>

            <div className="bg-[#151822] border border-slate-800/80 rounded-3xl p-6 shadow-sm">
              <span className="text-[11px] font-semibold text-blue-400 uppercase tracking-wider block">In Negotiation</span>
              <p className="font-playfair text-3xl font-black text-blue-400 mt-3">{countContacted}</p>
              <span className="text-[10px] text-slate-400 mt-1 block">Customer contacted / viewing set</span>
            </div>

            <div className="bg-[#151822] border border-slate-800/80 rounded-3xl p-6 shadow-sm">
              <span className="text-[11px] font-semibold text-emerald-400 uppercase tracking-wider block">Resolved / Closed</span>
              <p className="font-playfair text-3xl font-black text-emerald-400 mt-3">{countClosed}</p>
              <span className="text-[10px] text-emerald-400/80 flex items-center gap-1 mt-1">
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
                  className={`px-4 py-2 rounded-xl text-xs font-semibold transition ${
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
              <Search className="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                type="text"
                placeholder="Search by buyer, phone, vehicle..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                className="w-full bg-[#151822] border border-slate-800 text-xs font-medium text-white placeholder-slate-500 pl-10 pr-4 py-2.5 rounded-2xl focus:outline-none focus:border-red-600 transition"
              />
            </div>

          </div>

          {/* 5. Inquiries Data Table */}
          <div className="bg-[#151822] border border-slate-800/80 rounded-3xl overflow-hidden shadow-xl">
            {loading ? (
              <div className="py-20 text-center text-slate-400 text-xs font-medium">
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
                    <tr className="border-b border-slate-800 bg-[#12151d]/60 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                      <th className="py-4 px-6">Buyer Details</th>
                      <th className="py-4 px-6">Vehicle Referenced</th>
                      <th className="py-4 px-6">Inquiry Note</th>
                      <th className="py-4 px-6">Status Pipeline</th>
                      <th className="py-4 px-6 text-right">Quick Reach</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-800/60 text-xs font-normal">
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
                              onChange={(e) => handleStatusChange(inq.id, e.target.value)}
                              className={`text-[11px] font-bold rounded-xl px-3 py-1.5 border focus:outline-none transition ${
                                inq.status === 'New'
                                  ? 'bg-amber-500/10 text-amber-400 border-amber-500/30'
                                  : inq.status === 'Contacted'
                                  ? 'bg-blue-500/10 text-blue-400 border-blue-500/30'
                                  : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'
                              }`}
                            >
                              <option value="New" className="bg-[#151822] text-amber-400">New</option>
                              <option value="Contacted" className="bg-[#151822] text-blue-400">Contacted</option>
                              <option value="Closed" className="bg-[#151822] text-emerald-400">Closed</option>
                            </select>
                          </td>

                          {/* Action Channels */}
                          <td className="py-4 px-6 text-right">
                            <div className="flex items-center justify-end gap-2">
                              <a
                                href={waUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-[11px] font-bold transition flex items-center gap-1.5 shadow-md shadow-emerald-600/20"
                              >
                                <span>WhatsApp</span>
                              </a>
                              <a
                                href={`tel:${inq.phone_number}`}
                                className="p-2 bg-white/5 hover:bg-white/10 text-slate-300 rounded-xl transition"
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