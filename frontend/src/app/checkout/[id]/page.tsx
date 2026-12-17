import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { ArrowLeft } from 'lucide-react';
import CardMarks from '@/components/CardMarks';
import CheckoutSteps from '@/components/CheckoutSteps';
import RequireCustomer from '@/components/RequireCustomer';
import { apiUrl } from '@/lib/api';
import { formatRupees, type Vehicle } from '@/lib/catalog';
import CheckoutForm from './CheckoutForm';

export const metadata: Metadata = { title: 'Checkout - AutoMart' };

export default async function CheckoutPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const res = await fetch(apiUrl(`/api/vehicles/${encodeURIComponent(id)}`), { cache: 'no-store' });
  if (res.status === 404) notFound();
  if (!res.ok) throw new Error(`Vehicle request failed with HTTP ${res.status}`);
  const vehicle: Vehicle = (await res.json()).data;

  return (
    <RequireCustomer>
      <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
        <Link href={`/vehicles/${vehicle.id}`} className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground">
          <ArrowLeft className="h-4 w-4" /> Back to the car
        </Link>
        <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
          <h1 className="text-3xl font-bold tracking-tight">Checkout</h1>
          <CheckoutSteps current={0} />
        </div>

        <div className="mt-8 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_24rem]">
          <section className="rounded-2xl border border-border bg-card p-5 sm:p-8">
            {vehicle.status === 'Available' ? (
              <CheckoutForm vehicleId={vehicle.id} />
            ) : (
              <div className="py-8 text-center">
                <h2 className="text-xl font-bold">This car is no longer available</h2>
                <p className="mt-2 text-muted-foreground">It has been sold or reserved for another buyer.</p>
                <Link
                  href="/inventory"
                  className="mt-6 inline-flex h-11 items-center rounded-xl bg-brand-strong px-6 font-bold text-white hover:bg-red-700"
                >
                  See other cars
                </Link>
              </div>
            )}
          </section>

          <aside className="overflow-hidden rounded-2xl border border-border bg-surface-raised lg:sticky lg:top-24" aria-label="Order summary">
            <img src={vehicle.primary_image_url || '/hero-cars4.jpeg'} alt={vehicle.title} className="h-44 w-full object-cover" />
            <div className="p-5">
              <h2 className="font-sans text-lg font-bold leading-snug">{vehicle.title}</h2>
              <p className="mt-1 text-sm text-muted-foreground">
                {vehicle.mileage.toLocaleString('en-US')} km, {vehicle.fuel_type}, {vehicle.location}
              </p>
              <div className="mt-5 border-t border-border pt-4">
                <span className="text-sm text-muted-foreground">Total to pay</span>
                <p className="text-2xl font-bold">{formatRupees(vehicle.price)}</p>
              </div>
              <div className="mt-4">
                <CardMarks />
              </div>
            </div>
          </aside>
        </div>
      </main>
    </RequireCustomer>
  );
}
