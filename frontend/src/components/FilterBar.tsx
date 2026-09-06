'use client';

import { useRouter, useSearchParams } from 'next/navigation';
import { useState, useTransition } from 'react';
import { Filter, RotateCcw } from 'lucide-react';

export default function FilterBar() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const [, startTransition] = useTransition();

  const [brand, setBrand] = useState(searchParams.get('brand') || '');
  const [fuelType, setFuelType] = useState(searchParams.get('fuel_type') || '');
  const [maxPrice, setMaxPrice] = useState(searchParams.get('max_price') || '');

  const applyFilters = (e: React.FormEvent) => {
    e.preventDefault();
    const params = new URLSearchParams();
    if (brand) params.set('brand', brand);
    if (fuelType) params.set('fuel_type', fuelType);
    if (maxPrice) params.set('max_price', maxPrice);

    startTransition(() => {
      router.push(`/?${params.toString()}#inventory`);
    });
  };

  const resetFilters = () => {
    setBrand('');
    setFuelType('');
    setMaxPrice('');
    startTransition(() => {
      router.push('/#inventory');
    });
  };

  return (
    <form onSubmit={applyFilters} className="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm mb-10 font-poppins">
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
        <div>
          <label className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Brand</label>
          <select
            value={brand}
            onChange={(e) => setBrand(e.target.value)}
            className="w-full bg-slate-50 border border-slate-200 text-xs font-medium rounded-xl px-3.5 py-3 text-slate-800 focus:outline-none focus:border-blue-600 transition"
          >
            <option value="">All Brands</option>
            <option value="Toyota">Toyota</option>
            <option value="Honda">Honda</option>
            <option value="Suzuki">Suzuki</option>
          </select>
        </div>

        <div>
          <label className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Fuel Type</label>
          <select
            value={fuelType}
            onChange={(e) => setFuelType(e.target.value)}
            className="w-full bg-slate-50 border border-slate-200 text-xs font-medium rounded-xl px-3.5 py-3 text-slate-800 focus:outline-none focus:border-blue-600 transition"
          >
            <option value="">All Fuel Types</option>
            <option value="Petrol">Petrol</option>
            <option value="Hybrid">Hybrid</option>
            <option value="Diesel">Diesel</option>
            <option value="Electric">Electric</option>
          </select>
        </div>

        <div>
          <label className="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Max Budget (LKR)</label>
          <input
            type="number"
            placeholder="e.g. 10000000"
            value={maxPrice}
            onChange={(e) => setMaxPrice(e.target.value)}
            className="w-full bg-slate-50 border border-slate-200 text-xs font-medium rounded-xl px-3.5 py-3 text-slate-800 focus:outline-none focus:border-blue-600 transition"
          />
        </div>

        <div className="flex gap-2">
          <button
            type="submit"
            className="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold py-3 rounded-xl transition flex items-center justify-center gap-2 shadow-sm"
          >
            <Filter className="w-4 h-4" />
            <span>Apply Filters</span>
          </button>
          <button
            type="button"
            onClick={resetFilters}
            className="px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition flex items-center justify-center"
            title="Reset Filters"
          >
            <RotateCcw className="w-4 h-4" />
          </button>
        </div>
      </div>
    </form>
  );
}