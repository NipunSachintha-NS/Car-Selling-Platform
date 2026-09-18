'use client';

import { useRouter, useSearchParams } from 'next/navigation';
import { useState, useTransition } from 'react';
import { Filter, RotateCcw, Search } from 'lucide-react';

export default function InventoryFilters() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const [isPending, startTransition] = useTransition();

  const [search, setSearch] = useState(searchParams.get('search') || '');
  const [brand, setBrand] = useState(searchParams.get('brand') || '');
  const [fuelType, setFuelType] = useState(searchParams.get('fuel_type') || '');
  const [transmission, setTransmission] = useState(searchParams.get('transmission') || '');
  const [maxPrice, setMaxPrice] = useState(searchParams.get('max_price') || '');

  const applyFilters = (e?: React.FormEvent) => {
    if (e) e.preventDefault();
    const params = new URLSearchParams();
    if (search.trim()) params.set('search', search.trim());
    if (brand) params.set('brand', brand);
    if (fuelType) params.set('fuel_type', fuelType);
    if (transmission) params.set('transmission', transmission);
    if (maxPrice) params.set('max_price', maxPrice);

    startTransition(() => {
      const query = params.toString();
      router.push(query ? `/inventory?${query}` : '/inventory');
    });
  };

  const resetFilters = () => {
    setSearch('');
    setBrand('');
    setFuelType('');
    setTransmission('');
    setMaxPrice('');
    startTransition(() => {
      router.push('/inventory');
    });
  };

  return (
    <aside className="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-sm font-poppins space-y-6">
      <div className="flex items-center justify-between pb-4 border-b border-slate-100">
        <div className="flex items-center gap-2">
          <Filter className="w-4 h-4 text-red-600" />
          <h2 className="font-playfair text-lg font-bold text-slate-900">Filter Stock</h2>
        </div>
        <button
          type="button"
          onClick={resetFilters}
          disabled={isPending}
          className="text-[11px] font-semibold text-slate-400 hover:text-red-600 flex items-center gap-1 transition-colors"
        >
          <RotateCcw className="w-3 h-3" />
          <span>Reset</span>
        </button>
      </div>

      <form onSubmit={applyFilters} className="space-y-4">
        {/* Keyword Search */}
        <div>
          <label htmlFor="inventory-search" className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            Keyword
          </label>
          <div className="relative">
            <Search className="w-3.5 h-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input
              id="inventory-search"
              type="text"
              placeholder="Model, grade..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2.5 text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:border-red-600 transition"
            />
          </div>
        </div>

        {/* Brand */}
        <div>
          <label htmlFor="inventory-brand" className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            Make / Brand
          </label>
          <select
            id="inventory-brand"
            value={brand}
            onChange={(e) => setBrand(e.target.value)}
            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-medium text-slate-800 focus:outline-none focus:border-red-600 transition"
          >
            <option value="">All Brands</option>
            <option value="Toyota">Toyota</option>
            <option value="Honda">Honda</option>
            <option value="Suzuki">Suzuki</option>
            <option value="Nissan">Nissan</option>
          </select>
        </div>

        {/* Fuel Type */}
        <div>
          <label htmlFor="inventory-fuel" className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            Powertrain
          </label>
          <select
            id="inventory-fuel"
            value={fuelType}
            onChange={(e) => setFuelType(e.target.value)}
            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-medium text-slate-800 focus:outline-none focus:border-red-600 transition"
          >
            <option value="">All Fuel Types</option>
            <option value="Petrol">Petrol</option>
            <option value="Hybrid">Hybrid</option>
            <option value="Diesel">Diesel</option>
            <option value="Electric">Electric</option>
          </select>
        </div>

        {/* Transmission */}
        <div>
          <label htmlFor="inventory-transmission" className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            Gearbox
          </label>
          <select
            id="inventory-transmission"
            value={transmission}
            onChange={(e) => setTransmission(e.target.value)}
            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-medium text-slate-800 focus:outline-none focus:border-red-600 transition"
          >
            <option value="">All Transmissions</option>
            <option value="Automatic">Automatic</option>
            <option value="Manual">Manual</option>
            <option value="CVT">CVT</option>
          </select>
        </div>

        {/* Max Budget */}
        <div>
          <label htmlFor="inventory-max-price" className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            Budget Ceiling (LKR)
          </label>
          <input
            id="inventory-max-price"
            type="number"
            min="0"
            placeholder="e.g. 12000000"
            value={maxPrice}
            onChange={(e) => setMaxPrice(e.target.value)}
            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:border-red-600 transition"
          />
          <p className="mt-1.5 text-[11px] text-slate-500">Enter the full LKR amount: 100 Lakhs = 10,000,000 LKR.</p>
        </div>

        <button
          type="submit"
          disabled={isPending}
          className="w-full mt-2 py-3 bg-gradient-to-r from-red-600 to-red-500 hover:from-red-500 hover:to-red-600 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-md shadow-red-600/25"
        >
          {isPending ? 'Applying…' : 'Apply Filters'}
        </button>
      </form>
    </aside>
  );
}
