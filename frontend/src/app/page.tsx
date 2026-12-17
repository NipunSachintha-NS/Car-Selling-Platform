import Link from 'next/link';
import { ArrowRight, BadgeCheck, CreditCard, Search, Star } from 'lucide-react';
import CardMarks from '@/components/CardMarks';
import HomeHero from '@/components/home/HomeHero';
import ServicesCarousel from '@/components/ServicesCarousel';
import VehicleCard from '@/components/VehicleCard';
import { apiUrl } from '@/lib/api';
import { BRANDS, type Vehicle } from '@/lib/catalog';

const buyingSteps = [
  {
    icon: Search,
    title: 'Choose your car',
    text: 'Compare price, mileage and condition. Book a viewing first if you want to see it in person.',
  },
  {
    icon: CreditCard,
    title: 'Pay by card',
    text: 'Press Buy now, enter your details and pay on PayHere. We never see or store your card number.',
  },
  {
    icon: BadgeCheck,
    title: 'Collect it',
    text: 'The car is marked sold as soon as your payment is confirmed. Our team then arranges the papers and handover.',
  },
];

const testimonials = [
  {
    name: 'Niroshan Wickramasinghe',
    role: 'Purchased 2019 Toyota Premio',
    location: 'Colombo 07',
    rating: 5,
    comment: 'Found my Premio within 3 days. The inspection check gave me total confidence before transferring funds. Smooth and completely transparent process.',
  },
  {
    name: 'Dr. Sandali Jayawardena',
    role: 'Purchased 2020 Honda Vezel',
    location: 'Kandy',
    rating: 5,
    comment: 'What impressed me most was the honesty of the vehicle history report. The hybrid battery health was exactly as advertised.',
  },
  {
    name: 'Rohan Senanayake',
    role: 'Sold 2018 Suzuki Swift',
    location: 'Gampaha',
    rating: 5,
    comment: 'Listed my car on AutoMart and received genuine buyer inquiries on WhatsApp the very next morning without dealing with pushy brokers.',
  },
];

async function getVehicles(): Promise<Vehicle[] | null> {
  try {
    const res = await fetch(apiUrl('/api/vehicles'), { cache: 'no-store' });
    if (!res.ok) return null;
    const json = await res.json();
    return Array.isArray(json?.data) ? json.data : null;
  } catch (error) {
    console.error('Failed to fetch vehicles:', error);
    return null;
  }
}

export default async function HomePage() {
  const inventory = await getVehicles();
  const vehicles = inventory ?? [];

  return (
    <main>
      <HomeHero vehicles={vehicles} />

      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 md:py-20 lg:px-8" aria-labelledby="brands-title">
        <h2 id="brands-title" className="text-2xl font-bold tracking-tight md:text-3xl">
          Popular brands
        </h2>
        <ul className="mt-5 grid grid-cols-3 gap-2 sm:gap-3 lg:grid-cols-9">
          {BRANDS.map((brand) => (
            <li key={brand}>
              <Link
                href={`/inventory?brand=${brand}`}
                className="group flex h-full flex-col items-center gap-2 rounded-2xl border border-transparent bg-white p-2.5 pb-3.5 text-neutral-900 transition-colors hover:border-brand"
              >
                <span className="flex h-16 w-full items-center justify-center p-2 transition-transform group-hover:scale-105">
                  <img src={`/images/makes/${brand.toLowerCase()}.svg`} alt="" loading="lazy" className="h-full w-full object-contain" />
                </span>
                <span className="text-sm font-semibold">{brand}</span>
              </Link>
            </li>
          ))}
        </ul>
      </section>

      <section id="inventory" className="mx-auto max-w-7xl scroll-mt-20 px-4 pb-16 sm:px-6 md:pb-24 lg:px-8" aria-labelledby="latest-title">
        <div className="flex items-end justify-between gap-4">
          <h2 id="latest-title" className="text-2xl font-bold tracking-tight md:text-3xl">
            Latest cars for sale
          </h2>
          <Link href="/inventory" className="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-brand hover:underline">
            View all <ArrowRight className="h-4 w-4" aria-hidden="true" />
          </Link>
        </div>
        {vehicles.length === 0 ? (
          <p className="mt-6 rounded-2xl border border-border bg-card p-10 text-center text-muted-foreground">
            {inventory === null
              ? 'We could not load the cars right now. Please try again shortly.'
              : 'There are no cars for sale right now. Please check back soon.'}
          </p>
        ) : (
          <ul className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {vehicles.slice(0, 6).map((v) => (
              <li key={v.id}>
                <VehicleCard vehicle={v} />
              </li>
            ))}
          </ul>
        )}
      </section>

      <section className="border-y border-border bg-surface-section py-16 md:py-24" aria-labelledby="how-title">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <div className="flex flex-wrap items-end justify-between gap-4">
            <h2 id="how-title" className="max-w-xl text-3xl font-bold tracking-tight md:text-4xl">
              Buy your car in three steps
            </h2>
            <CardMarks />
          </div>
          <ol className="mt-10 grid gap-8 md:grid-cols-3">
            {buyingSteps.map(({ icon: Icon, title, text }, i) => (
              <li key={title} className="border-t-2 border-brand-strong pt-5">
                <div className="flex items-center justify-between">
                  <Icon className="h-7 w-7 text-brand" aria-hidden="true" />
                  <span className="font-display text-3xl font-bold text-white/20" aria-hidden="true">
                    {i + 1}
                  </span>
                </div>
                <h3 className="mt-4 text-xl font-bold">{title}</h3>
                <p className="mt-2 leading-relaxed text-muted-foreground">{text}</p>
              </li>
            ))}
          </ol>
        </div>
      </section>

      <ServicesCarousel />

      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 md:py-24 lg:px-8" aria-labelledby="reviews-title">
        <h2 id="reviews-title" className="text-3xl font-bold tracking-tight md:text-4xl">
          What our clients say
        </h2>
        <div className="mt-8 grid gap-5 md:grid-cols-3">
          {testimonials.map((t) => (
            <figure key={t.name} className="flex flex-col rounded-2xl border border-border bg-card p-6">
              <div className="flex gap-1" role="img" aria-label={`${t.rating} out of 5 stars`}>
                {Array.from({ length: t.rating }, (_, i) => (
                  <Star key={i} className="h-4 w-4 fill-amber-400 text-amber-400" />
                ))}
              </div>
              <blockquote className="mb-6 mt-4 leading-relaxed text-foreground/85">&ldquo;{t.comment}&rdquo;</blockquote>
              <figcaption className="mt-auto border-t border-border pt-4">
                <span className="block font-bold">{t.name}</span>
                <span className="text-sm text-muted-foreground">
                  {t.role}, {t.location}
                </span>
              </figcaption>
            </figure>
          ))}
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 pb-16 sm:px-6 md:pb-24 lg:px-8" aria-labelledby="sell-title">
        <div className="relative grid overflow-hidden rounded-2xl border border-border bg-surface-raised lg:grid-cols-2">
          <div className="relative z-10 p-6 sm:p-10">
            <h2 id="sell-title" className="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">
              Selling your car?
            </h2>
            <p className="mt-3 max-w-md text-muted-foreground sm:text-lg">
              Our team values it, prepares it and finds the right buyer. Tell us what you have to get started.
            </p>
            <Link
              href="/contact"
              className="mt-6 inline-flex h-12 items-center gap-2 rounded-xl bg-brand-strong px-6 font-bold text-white transition-colors hover:bg-red-700"
            >
              Talk to our team <ArrowRight className="h-4 w-4" aria-hidden="true" />
            </Link>
          </div>
          <div className="relative h-56 lg:h-auto" aria-hidden="true">
            <div className="absolute inset-0 bg-[linear-gradient(135deg,#cd2026,#8e0f14)] [clip-path:polygon(18%_0,100%_0,100%_100%,0_100%)]" />
            <img
              src="/images/about/white-sports-car.webp"
              alt=""
              loading="lazy"
              className="absolute bottom-4 right-4 h-auto max-h-[88%] w-[82%] object-contain"
            />
          </div>
        </div>
      </section>
    </main>
  );
}
