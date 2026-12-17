import Link from 'next/link';
import { Car } from 'lucide-react';

export default function Logo() {
  return (
    <Link href="/" className="inline-flex items-center gap-2.5" aria-label="AutoMart home">
      <span className="grid h-9 w-9 place-items-center rounded-xl bg-brand-strong">
        <Car className="h-5 w-5 text-white" aria-hidden="true" />
      </span>
      <span className="font-display text-xl font-bold leading-none tracking-tight">
        AUTO<span className="text-brand">MART</span>
      </span>
    </Link>
  );
}
