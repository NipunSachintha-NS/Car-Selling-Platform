'use client';

import { useState, type FormEvent, type ReactNode } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { ChevronDown, Gauge, Leaf, Sparkles, Tag, Zap, type LucideIcon } from 'lucide-react';
import { askAssistant } from '@/components/AiAssistantDrawer';
import { BODY_TYPES, BRANDS, FUEL_TYPES, type Vehicle } from '@/lib/catalog';

const BUDGETS = [5000000, 10000000, 15000000, 20000000, 30000000];

const CHIPS: { icon: LucideIcon; label: string; query: string; match: (v: Vehicle) => boolean }[] = [
  { icon: Leaf, label: 'Hybrid', query: 'fuel_type=Hybrid', match: (v) => v.fuel_type === 'Hybrid' },
  { icon: Zap, label: 'Electric', query: 'fuel_type=Electric', match: (v) => v.fuel_type === 'Electric' },
  { icon: Gauge, label: 'Automatic', query: 'transmission=Automatic', match: (v) => v.transmission === 'Automatic' },
  { icon: Tag, label: 'Under 100 Lakhs', query: 'max_price=10000000', match: (v) => v.price <= 10000000 },
  { icon: Tag, label: 'Under 150 Lakhs', query: 'max_price=15000000', match: (v) => v.price <= 15000000 },
];

const selectClass = 'w-full min-w-0 appearance-none truncate bg-transparent pr-7 text-[15px] outline-none';

function Field({ label, children }: { label: string; children: ReactNode }) {
  return (
    <label className="relative flex h-12 min-w-0 items-center rounded-lg border border-white/30 bg-background px-3.5 transition-colors focus-within:border-brand hover:border-white/60">
      <span className="sr-only">{label}</span>
      {children}
      <ChevronDown className="pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2" aria-hidden="true" />
    </label>
  );
}

export default function HomeHero({ vehicles }: { vehicles: Vehicle[] }) {
  const router = useRouter();
  const [tab, setTab] = useState<'find' | 'ai'>('find');
  const [brand, setBrand] = useState('');
  const [fuel, setFuel] = useState('');
  const [budget, setBudget] = useState('');
  const [question, setQuestion] = useState('');

  const brands = [...new Set([...BRANDS, ...vehicles.map((v) => v.brand)])];
  const count = vehicles.filter(
    (v) => (!brand || v.brand === brand) && (!fuel || v.fuel_type === fuel) && (!budget || v.price <= Number(budget)),
  ).length;
  const chips = CHIPS.map((c) => ({ ...c, count: vehicles.filter(c.match).length })).filter((c) => c.count > 0);

  const search = (e: FormEvent) => {
    e.preventDefault();
    const params = new URLSearchParams();
    if (brand) params.set('brand', brand);
    if (fuel) params.set('fuel_type', fuel);
    if (budget) params.set('max_price', budget);
    router.push(params.size ? `/inventory?${params}` : '/inventory');
  };

  const ask = (e: FormEvent) => {
    e.preventDefault();
    askAssistant(question.trim());
    setQuestion('');
  };

  return (
    <>
      <section className="relative isolate overflow-hidden" aria-labelledby="hero-title">
        <div className="home-hero-red absolute inset-0" aria-hidden="true" />
        <div className="home-hero-line absolute inset-0" aria-hidden="true" />
        <div className="home-hero-photo absolute inset-0 bg-[#0c1a20]" aria-hidden="true">
          <img
            src="/images/sell-banner/sports-car-dusk-1280.webp"
            alt=""
            width={1280}
            height={720}
            fetchPriority="high"
            className="absolute right-0 top-0 h-[84%] w-1/2 object-cover object-[55%_60%] lg:h-[80%]"
          />
        </div>

        <div className="relative mx-auto h-[260px] max-w-7xl px-4 pt-10 text-white sm:h-[360px] sm:px-6 sm:pt-14 lg:h-[470px] lg:px-8 lg:pt-20">
          <h1
            id="hero-title"
            className="animate-fade-in-up max-w-[56%] text-balance text-[1.55rem] font-bold leading-[1.08] tracking-tight sm:max-w-[50%] sm:text-[2.5rem] sm:leading-[1.04] lg:text-[3.6rem]"
          >
            Find your car. Buy it online.
          </h1>
          <p className="animate-fade-in-up mt-4 hidden max-w-[44%] text-lg text-white/90 sm:block lg:max-w-md">
            Inspected Japanese and European cars across Sri Lanka, with secure card payment.
          </p>
        </div>
      </section>

      <div className="relative z-10 mx-auto -mt-11 max-w-7xl px-4 sm:px-6 lg:-mt-24 lg:px-8">
        <div className="rounded-2xl border border-border bg-surface-raised shadow-[0_40px_90px_rgba(0,0,0,0.55)]">
          <div
            role="tablist"
            aria-label="How do you want to search?"
            className="flex h-14 items-center gap-6 border-b border-border px-4 sm:px-6"
          >
            {(['find', 'ai'] as const).map((t) => (
              <button
                key={t}
                type="button"
                role="tab"
                id={`hero-tab-${t}`}
                aria-selected={tab === t}
                aria-controls={`hero-panel-${t}`}
                onClick={() => setTab(t)}
                className={`inline-flex h-full items-center gap-2 border-b-2 text-sm font-bold transition-colors sm:text-[15px] ${
                  tab === t ? 'border-brand' : 'border-transparent text-muted-foreground hover:text-foreground'
                }`}
              >
                {t === 'ai' && <Sparkles className="h-4 w-4 text-brand" aria-hidden="true" />}
                {t === 'find' ? 'Find a car' : 'Ask our AI assistant'}
              </button>
            ))}
          </div>

          <div className="px-4 pb-5 pt-4 sm:px-6 sm:pt-5">
            {tab === 'find' ? (
              <form
                id="hero-panel-find"
                role="tabpanel"
                aria-labelledby="hero-tab-find"
                onSubmit={search}
                className="grid grid-cols-2 gap-3 lg:grid-cols-[repeat(3,minmax(0,1fr))_15rem]"
              >
                <Field label="Make">
                  <select value={brand} onChange={(e) => setBrand(e.target.value)} className={selectClass}>
                    <option value="">All makes</option>
                    {brands.map((b) => (
                      <option key={b}>{b}</option>
                    ))}
                  </select>
                </Field>
                <Field label="Fuel type">
                  <select value={fuel} onChange={(e) => setFuel(e.target.value)} className={selectClass}>
                    <option value="">Any fuel type</option>
                    {FUEL_TYPES.map((f) => (
                      <option key={f}>{f}</option>
                    ))}
                  </select>
                </Field>
                <div className="col-span-2 lg:col-span-1">
                  <Field label="Budget">
                    <select value={budget} onChange={(e) => setBudget(e.target.value)} className={selectClass}>
                      <option value="">Any budget</option>
                      {BUDGETS.map((b) => (
                        <option key={b} value={b}>
                          Under {b / 100000} Lakhs
                        </option>
                      ))}
                    </select>
                  </Field>
                </div>
                <button
                  type="submit"
                  className="col-span-2 h-12 rounded-full bg-brand-strong text-base font-bold text-white transition-colors hover:bg-red-700 lg:col-span-1"
                >
                  <span aria-live="polite">
                    Show {count} {count === 1 ? 'car' : 'cars'}
                  </span>
                </button>
              </form>
            ) : (
              <form id="hero-panel-ai" role="tabpanel" aria-labelledby="hero-tab-ai" onSubmit={ask} className="flex gap-3">
                <label htmlFor="hero-ai" className="sr-only">
                  Describe the car you want
                </label>
                <input
                  id="hero-ai"
                  value={question}
                  onChange={(e) => setQuestion(e.target.value)}
                  maxLength={500}
                  autoComplete="off"
                  placeholder="e.g. a hybrid SUV under 150 lakhs"
                  className="h-12 min-w-0 flex-1 rounded-lg border border-white/30 bg-background px-4 outline-none placeholder:text-muted-foreground focus:border-brand"
                />
                <button
                  type="submit"
                  className="inline-flex h-12 shrink-0 items-center gap-2 rounded-full bg-brand-strong px-6 font-bold text-white transition-colors hover:bg-red-700"
                >
                  <Sparkles className="h-4 w-4" aria-hidden="true" /> Ask
                </button>
              </form>
            )}

            <h2 className="mt-6 font-sans text-[15px] font-bold">Browse by body type</h2>
            <ul className="mt-2 grid grid-cols-4 lg:grid-cols-8">
              {BODY_TYPES.map((b) => (
                <li key={b}>
                  <Link
                    href={`/inventory?body_type=${b}`}
                    className="group flex flex-col items-center rounded-xl px-1 pb-2.5 pt-1.5 text-center transition-colors hover:bg-white/5"
                  >
                    <img
                      src={`/images/body-types/${b.toLowerCase()}.webp`}
                      alt=""
                      width={480}
                      height={220}
                      className="aspect-[480/220] h-auto w-full max-w-[140px] object-contain transition-transform duration-200 group-hover:-translate-y-0.5"
                    />
                    <span className="mt-1 text-[13px] font-bold group-hover:text-brand sm:text-[15px]">{b}</span>
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        </div>

        {chips.length > 0 && (
          <ul className="mt-4 flex gap-2.5 overflow-x-auto pb-1 lg:flex-wrap lg:justify-center" aria-label="Quick filters">
            {chips.map(({ icon: Icon, label, query, count: n }) => (
              <li key={query} className="shrink-0">
                <Link
                  href={`/inventory?${query}`}
                  className="inline-flex h-10 items-center gap-2 whitespace-nowrap rounded-xl border border-border bg-surface-raised px-3.5 text-sm font-semibold hover:border-brand/50"
                >
                  <Icon className="h-4 w-4 text-brand" aria-hidden="true" />
                  {label}
                  <span className="font-medium text-muted-foreground">{n}</span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </div>
    </>
  );
}
