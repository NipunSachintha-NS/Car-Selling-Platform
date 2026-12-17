import Link from 'next/link';
import { Calendar, CreditCard, Fuel, Gauge, MapPin } from 'lucide-react';
import { formatLakhs, type Vehicle } from '@/lib/catalog';

export default function VehicleCard({ vehicle }: { vehicle: Vehicle }) {
  const href = `/vehicles/${vehicle.id}`;

  return (
    <article className="group flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-card transition-colors hover:border-brand/50">
      <Link href={href} className="relative block h-52 overflow-hidden bg-muted" tabIndex={-1} aria-hidden="true">
        <img
          src={vehicle.primary_image_url || '/hero-cars4.jpeg'}
          alt=""
          loading="lazy"
          className="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
        />
        <span className="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-black/75 px-2.5 py-1 text-[11px] font-semibold text-white">
          <MapPin className="h-3 w-3" /> {vehicle.location}
        </span>
      </Link>

      <div className="flex flex-1 flex-col p-5">
        <div className="flex items-center justify-between text-xs font-semibold">
          <span className="text-brand">{vehicle.brand}</span>
          <span className="flex items-center gap-1 text-muted-foreground">
            <Calendar className="h-3.5 w-3.5" /> {vehicle.manufacture_year}
          </span>
        </div>
        <h3 className="mt-1 line-clamp-1 font-sans text-base font-bold">
          <Link href={href} className="hover:text-brand">
            {vehicle.title}
          </Link>
        </h3>
        <p className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
          <span className="flex items-center gap-1">
            <Gauge className="h-3.5 w-3.5 text-brand" /> {vehicle.mileage.toLocaleString('en-US')} km
          </span>
          <span className="flex items-center gap-1">
            <Fuel className="h-3.5 w-3.5 text-brand" /> {vehicle.fuel_type}
          </span>
          <span>{vehicle.transmission}</span>
        </p>

        <p className="mt-auto pt-5 text-xl font-bold">{formatLakhs(vehicle.price)}</p>
        <div className="mt-3 grid grid-cols-2 gap-2">
          <Link
            href={href}
            className="inline-flex h-11 items-center justify-center rounded-xl border border-input text-sm font-semibold transition-colors hover:bg-white/5"
          >
            View details
          </Link>
          <Link
            href={`/checkout/${vehicle.id}`}
            className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-brand-strong text-sm font-bold text-white transition-colors hover:bg-red-700"
          >
            <CreditCard className="h-4 w-4" /> Buy now
          </Link>
        </div>
      </div>
    </article>
  );
}
