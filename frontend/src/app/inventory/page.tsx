import Link from 'next/link';
import { CheckCircle2 } from 'lucide-react';
import BannerPhoto from '@/components/BannerPhoto';
import InventoryFilters from '@/components/InventoryFilters';
import VehicleCard from '@/components/VehicleCard';
import { apiUrl } from '@/lib/api';
import type { Vehicle } from '@/lib/catalog';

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
    <main className="min-h-screen bg-background text-foreground font-sans pb-20">
      
      {/* 1. Header Banner */}
      <section className="bg-surface-section text-white py-16 lg:py-20 border-b border-border relative overflow-hidden">
        <BannerPhoto image="/images/inventory/car-lot" />

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 [text-shadow:0_2px_14px_rgb(0_0_0/0.65)]">
          <div className="max-w-2xl">
            <h1 className="font-display text-4xl sm:text-5xl font-black tracking-tight text-white">
              Vehicle Inventory<span className="text-brand">.</span>
            </h1>
            <p className="text-white/90 text-xs sm:text-sm mt-3 leading-relaxed">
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
            
            <div className="flex items-center justify-between pb-3 border-b border-border">
              <span className="text-xs font-semibold text-muted-foreground">
                {inventory === null ? 'Inventory unavailable' : <>Found <strong className="text-foreground font-bold">{vehicles.length}</strong> vehicles matching criteria</>}
              </span>
              <span className="text-[11px] font-medium text-emerald-400 flex items-center gap-1.5">
                <CheckCircle2 className="w-3.5 h-3.5" /> All units ready for viewing
              </span>
            </div>

            {inventory === null ? (
              <div role="alert" className="rounded-3xl border border-red-200 bg-card p-8 text-center">
                <h2 className="text-xl font-bold text-foreground">Unable to load inventory</h2>
                <p className="mt-2 text-sm text-muted-foreground">We could not reach the vehicle inventory. Please try again shortly.</p>
              </div>
            ) : vehicles.length === 0 ? (
              <div className="py-24 bg-card border border-border rounded-3xl text-center p-8 shadow-sm">
                <p className="font-display text-xl font-bold text-foreground">No vehicles match your search</p>
                <p className="text-xs text-muted-foreground mt-2">Try relaxing your budget or powertrain criteria to see more units.</p>
                <Link
                  href="/inventory"
                  className="mt-5 inline-block text-xs font-bold text-brand hover:underline uppercase tracking-wider"
                >
                  Clear All Filters
                </Link>
              </div>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                {vehicles.map((car) => (
                  <VehicleCard key={car.id} vehicle={car} />
                ))}
              </div>
            )}

          </div>
        </div>
      </div>
    </main>
  );
}
