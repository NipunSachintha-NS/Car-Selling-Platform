import Link from 'next/link';
import { Gauge, Fuel, Calendar, ArrowUpRight, CheckCircle2 } from 'lucide-react';
import InventoryFilters from '@/components/InventoryFilters';
import { apiUrl } from '@/lib/api';

interface Vehicle {
  id: number;
  title: string;
  brand: string;
  model: string;
  manufacture_year: number;
  price: number;
  mileage: number;
  fuel_type: string;
  transmission: string;
  location: string;
  primary_image_url: string;
  features?: string[];
}

async function getInventory(searchParams?: { [key: string]: string | string[] | undefined }): Promise<Vehicle[] | null> {
  try {
    const query = new URLSearchParams();

    for (const [key, value] of Object.entries(searchParams ?? {})) {
      const normalizedValue = Array.isArray(value) ? value[0] : value;
      if (normalizedValue?.trim()) query.set(key, normalizedValue.trim());
    }

    const endpoint = apiUrl(`/api/vehicles${query.size ? `?${query}` : ''}`);

    const res = await fetch(endpoint, {
      cache: 'no-store',
    });

    if (!res.ok) return null;
    const json = await res.json();
    return Array.isArray(json?.data) ? json.data : null;
  } catch (error) {
    console.error('Failed to fetch inventory:', error);
    return null;
  }
}

export default async function InventoryPage({
  searchParams,
}: {
  searchParams: Promise<{ [key: string]: string | string[] | undefined }>;
}) {
  const params = await searchParams;
  const inventory = await getInventory(params);
  const vehicles = inventory ?? [];

  return (
    <main className="min-h-screen bg-[#f8fafc] text-slate-900 font-poppins pb-20">
      
      {/* 1. Header Banner */}
      <section className="bg-[#0b0c10] text-white py-14 border-b border-slate-900 relative overflow-hidden">
        <div className="absolute top-1/2 right-10 -translate-y-1/2 w-80 h-80 bg-red-600/10 rounded-full blur-[100px] pointer-events-none" />
        
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="max-w-2xl">
            <h1 className="font-playfair text-4xl sm:text-5xl font-black tracking-tight text-white">
              Vehicle Inventory<span className="text-red-600">.</span>
            </h1>
            <p className="text-slate-400 text-xs sm:text-sm mt-3 leading-relaxed">
              Explore inspected Japanese, European, and local market vehicles with certified condition sheets and immediate inspection eligibility.
            </p>
          </div>
        </div>
      </section>

      {/* 2. Main Body Grid: Sidebar + Product Grid */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10">
        <div className="grid grid-cols-1 lg:grid-cols-4 gap-8 items-start">
          
          {/* Left Column: Filter Panel */}
          <div className="lg:col-span-1 lg:sticky lg:top-24">
            <InventoryFilters key={JSON.stringify(params)} />
          </div>

          {/* Right Column: Listing Cards */}
          <div className="lg:col-span-3 space-y-6">
            
            <div className="flex items-center justify-between pb-3 border-b border-slate-200">
              <span className="text-xs font-semibold text-slate-500">
                {inventory === null ? 'Inventory unavailable' : <>Found <strong className="text-slate-900 font-bold">{vehicles.length}</strong> vehicles matching criteria</>}
              </span>
              <span className="text-[11px] font-medium text-emerald-600 flex items-center gap-1.5">
                <CheckCircle2 className="w-3.5 h-3.5" /> All units ready for viewing
              </span>
            </div>

            {inventory === null ? (
              <div role="alert" className="rounded-3xl border border-red-200 bg-white p-8 text-center">
                <h2 className="text-xl font-bold text-slate-900">Unable to load inventory</h2>
                <p className="mt-2 text-sm text-slate-600">We could not reach the vehicle inventory. Please try again shortly.</p>
              </div>
            ) : vehicles.length === 0 ? (
              <div className="py-24 bg-white border border-slate-200/90 rounded-3xl text-center p-8 shadow-sm">
                <p className="font-playfair text-xl font-bold text-slate-800">No vehicles match your search</p>
                <p className="text-xs text-slate-500 mt-2">Try relaxing your budget or powertrain criteria to see more units.</p>
                <Link
                  href="/inventory"
                  className="mt-5 inline-block text-xs font-bold text-red-600 hover:underline uppercase tracking-wider"
                >
                  Clear All Filters
                </Link>
              </div>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                {vehicles.map((car) => (
                  <article
                    key={car.id}
                    className="group bg-white border border-slate-200/90 rounded-3xl overflow-hidden hover:shadow-xl hover:shadow-slate-200/60 transition-all duration-300 flex flex-col justify-between"
                  >
                    <div>
                      {/* Image Frame */}
                      <div className="relative h-52 w-full bg-slate-100 overflow-hidden">
                        <img
                          src={car.primary_image_url || '/hero-cars4.jpeg'}
                          alt={car.title}
                          loading="lazy"
                          className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                        />
                        <span className="absolute top-3 left-3 bg-black/75 backdrop-blur-md text-white text-[10px] font-semibold px-2.5 py-1 rounded-full">
                          {car.location}
                        </span>
                      </div>

                      {/* Content */}
                      <div className="p-5">
                        <div className="flex items-center justify-between text-xs font-semibold text-slate-400 mb-1">
                          <span className="text-red-600 uppercase tracking-wider">{car.brand}</span>
                          <span className="flex items-center gap-1">
                            <Calendar className="w-3.5 h-3.5 text-slate-400" />
                            {car.manufacture_year}
                          </span>
                        </div>

                        <h2 className="font-poppins text-base text-slate-900 leading-snug line-clamp-1 group-hover:text-red-600 transition-colors">
                          {car.title}
                        </h2>

                        {/* Specs Grid */}
                        <div className="mt-4 grid grid-cols-3 gap-2 py-2.5 border-y border-slate-100 text-[11px] font-medium text-slate-600 text-center">
                          <div className="flex items-center justify-center gap-1">
                            <Gauge className="w-3 h-3 text-red-500" />
                            <span>{car.mileage.toLocaleString()} km</span>
                          </div>
                          <div className="flex items-center justify-center gap-1 border-x border-slate-100">
                            <Fuel className="w-3 h-3 text-red-500" />
                            <span>{car.fuel_type}</span>
                          </div>
                          <div className="flex items-center justify-center">
                            <span>{car.transmission}</span>
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Price & Link */}
                    <div className="px-5 pb-5 pt-2 flex items-center justify-between border-t border-slate-50">
                      <div>
                        <span className="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block leading-tight">
                          Price
                        </span>
                        <span className="font-poppins text-lg font-bold text-slate-900">
                          LKR {(car.price / 100000).toFixed(2)} Lakhs
                        </span>
                      </div>

                      <Link
                        href={`/vehicles/${car.id}`}
                        className="inline-flex items-center gap-1 bg-slate-900 hover:bg-red-600 text-white text-xs font-semibold px-3.5 py-2.5 rounded-xl transition-colors shadow-sm"
                      >
                        <span>View</span>
                        <ArrowUpRight className="w-3.5 h-3.5" />
                      </Link>
                    </div>
                  </article>
                ))}
              </div>
            )}

          </div>
        </div>
      </div>
    </main>
  );
}
