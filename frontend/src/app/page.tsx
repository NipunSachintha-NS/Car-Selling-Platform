import Link from 'next/link';
import ServicesCarousel from '@/components/ServicesCarousel';
import { 
  Fuel, 
  Gauge, 
  Calendar, 
  ShieldCheck, 
  Sparkles, 
  ArrowUpRight, 
  Award, 
  Headphones, 
  Star, 
  CarFront, 
  FileCheck2, 
  BadgePercent, 
  Wrench,
  Quote
} from 'lucide-react';

function FilterBar() {
  return (
    <form
      method="get"
      className="mb-8 grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5"
    >
      <input
        name="brand"
        placeholder="Brand"
        className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-blue-500"
      />
      <select
        name="fuel_type"
        defaultValue=""
        className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-blue-500"
      >
        <option value="">Any fuel type</option>
        <option value="Petrol">Petrol</option>
        <option value="Diesel">Diesel</option>
        <option value="Hybrid">Hybrid</option>
        <option value="Electric">Electric</option>
      </select>
      <select
        name="transmission"
        defaultValue=""
        className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-blue-500"
      >
        <option value="">Any transmission</option>
        <option value="Automatic">Automatic</option>
        <option value="Manual">Manual</option>
      </select>
      <input
        name="location"
        placeholder="Location"
        className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-blue-500"
      />
      <button
        type="submit"
        className="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-blue-700"
      >
        Apply filters
      </button>
    </form>
  );
}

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
}

async function getVehicles(searchParams?: { [key: string]: string | undefined }): Promise<Vehicle[]> {
  try {
    const query = new URLSearchParams(
      Object.entries(searchParams || {}).filter(([_, v]) => Boolean(v)) as [string, string][]
    ).toString();

    const res = await fetch(`http://127.0.0.1:8000/api/vehicles?${query}`, {
      cache: 'no-store',
    });

    if (!res.ok) return [];
    const json = await res.json();
    return Array.isArray(json?.data) ? json.data : [];
  } catch (error) {
    console.error('Failed to fetch vehicles:', error);
    return [];
  }
}

export default async function HomePage({
  searchParams,
}: {
  searchParams: Promise<{ [key: string]: string | undefined }>;
}) {
  const params = await searchParams;
  const rawVehicles = await getVehicles(params);
  const vehicles = Array.isArray(rawVehicles) ? rawVehicles : [];

  const services = [
    {
      icon: CarFront,
      title: 'Verified Direct Sales',
      desc: 'Connect directly with verified vehicle owners. Transparent pricing with zero hidden intermediary broker markups.',
    },
    {
      icon: FileCheck2,
      title: 'Multi-Point Inspection',
      desc: 'Detailed structural, mechanical, and hybrid battery health reports verified by licensed third-party automobile engineers.',
    },
    {
      icon: BadgePercent,
      title: 'Leasing & Financing Support',
      desc: 'Expedited loan approvals with major local banking partners at competitive interest rates and flexible tenures.',
    },
    {
      icon: Wrench,
      title: 'Registration & Transfer',
      desc: 'End-to-end documentation processing including RMV ownership transfer, revenue license clearance, and insurance setup.',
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

  return (
    <div className="min-h-screen bg-[#f8fafc] text-slate-900 font-poppins">
      
      {/* 1. Hero Section */}
      <section className="relative overflow-hidden bg-slate-950 text-white py-20 lg:py-28 border-b border-slate-800">
        {/* 1. Transparent Background Image */}
        <div 
          className="absolute inset-0 bg-cover bg-center bg-no-repeat opacity-25 z-0"
          style={{
            backgroundImage: `url('/hero-cars4.jpeg')`,
          }}
        />

        {/* 2. Gradient Overlay for soft fade and contrast */}
        <div className="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/80 to-transparent z-[1]" />
        <div className="absolute inset-0 bg-gradient-to-t from-slate-950 via-transparent to-slate-950/60 z-[1]" />

        {/* 3. Subtle Dot Pattern */}
        <div className="absolute inset-0 opacity-15 bg-[radial-gradient(#3b82f6_1px,transparent_1px)] [background-size:16px_16px] z-[2]" />
        
        {/* 4. Section Content */}
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="max-w-3xl space-y-6">
            <div className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-500/10 border border-blue-500/20 text-blue-400 text-xs font-semibold tracking-wide">
              <Sparkles className="w-3.5 h-3.5" />
              <span>Verified Direct Vehicle Inventory</span>
            </div>

            <h1 className="font-playfair text-4xl sm:text-6xl font-extrabold tracking-tight text-white leading-tight">
              Find, inspect, and acquire your ideal vehicle.
            </h1>

            <p className="text-slate-300 text-sm sm:text-base leading-relaxed max-w-2xl font-normal">
              Browse thoroughly vetted Japanese and European vehicles with full service histories, certified odometer readings, and immediate island-wide inspection arrangements.
            </p>

            {/* Quick Metrics */}
            <div className="pt-4 grid grid-cols-3 gap-6 border-t border-slate-800/80 max-w-lg">
              <div>
                <span className="font-playfair text-2xl font-black text-white block">100%</span>
                <span className="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Inspected</span>
              </div>
              <div>
                <span className="font-playfair text-2xl font-black text-white block">Direct</span>
                <span className="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Owner Pricing</span>
              </div>
              <div>
                <span className="font-playfair text-2xl font-black text-white block">Instant</span>
                <span className="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Inquiry Response</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 2. Inventory & Filters Section */}
      <section id="inventory" className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 scroll-mt-20">
        <div className="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
          <div>
            <span className="text-xs font-bold text-blue-600 uppercase tracking-widest block mb-1">
              Available Inventory
            </span>
            <h2 className="font-playfair text-3xl font-extrabold text-slate-900 tracking-tight">
              Featured Cars on Sale
            </h2>
          </div>
          <span className="text-xs font-medium text-slate-500 bg-white border border-slate-200 px-3.5 py-1.5 rounded-full self-start md:self-auto">
            Showing <strong className="text-slate-900 font-semibold">{vehicles.length}</strong> active units
          </span>
        </div>

        {/* Filter Bar Component */}
        <FilterBar />

        {/* Vehicle Cards Grid */}
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
          {vehicles.length === 0 ? (
            <div className="col-span-full py-24 bg-white border border-slate-200 rounded-3xl text-center p-8 shadow-sm">
              <p className="text-slate-500 text-sm font-medium">No vehicles matched your current filter selection.</p>
              <Link
                href="/"
                className="mt-4 inline-block text-xs font-semibold text-blue-600 hover:underline"
              >
                Clear all filters
              </Link>
            </div>
          ) : (
            vehicles.map((car) => (
              <div
                key={car.id}
                className="group bg-white border border-slate-200/90 rounded-3xl overflow-hidden hover:shadow-xl hover:shadow-slate-200/60 transition-all duration-300 flex flex-col justify-between"
              >
                <div>
                  <div className="relative h-56 w-full bg-slate-100 overflow-hidden">
                    <img
                      src={car.primary_image_url}
                      alt={car.title}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                    />
                    <div className="absolute top-3.5 left-3.5 bg-slate-950/75 backdrop-blur-md text-white text-[10px] font-semibold tracking-wide px-3 py-1 rounded-full">
                      {car.location}
                    </div>
                  </div>

                  <div className="p-6">
                    <div className="flex items-center justify-between text-xs font-semibold text-slate-400 mb-1.5">
                      <span className="text-blue-600 uppercase tracking-wider">{car.brand}</span>
                      <span className="flex items-center gap-1">
                        <Calendar className="w-3.5 h-3.5 text-slate-400" />
                        {car.manufacture_year}
                      </span>
                    </div>

                    <h3 className="font-playfair text-lg font-bold text-slate-900 leading-snug line-clamp-1 group-hover:text-blue-600 transition-colors">
                      {car.title}
                    </h3>

                    <div className="mt-5 grid grid-cols-3 gap-2 py-3 border-y border-slate-100 text-[11px] font-medium text-slate-600 text-center">
                      <div className="flex items-center justify-center gap-1.5">
                        <Gauge className="w-3.5 h-3.5 text-blue-500" />
                        <span>{car.mileage.toLocaleString()} km</span>
                      </div>
                      <div className="flex items-center justify-center gap-1.5 border-x border-slate-100">
                        <Fuel className="w-3.5 h-3.5 text-blue-500" />
                        <span>{car.fuel_type}</span>
                      </div>
                      <div className="flex items-center justify-center">
                        <span>{car.transmission}</span>
                      </div>
                    </div>
                  </div>
                </div>

                <div className="px-6 pb-6 pt-2 flex items-center justify-between border-t border-slate-50">
                  <div>
                    <span className="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block leading-tight">
                      Price
                    </span>
                    <span className="font-playfair text-xl font-extrabold text-blue-600">
                      LKR {(car.price / 100000).toFixed(2)} Lakhs
                    </span>
                  </div>

                  <Link
                    href={`/vehicles/${car.id}`}
                    className="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors shadow-sm"
                  >
                    <span>Inspect</span>
                    <ArrowUpRight className="w-3.5 h-3.5" />
                  </Link>
                </div>
              </div>
            ))
          )}
        </div>
      </section>

      {/* 3. Our Services Section */}

       <ServicesCarousel />

      {/* 4. What Our Clients Say About Us Section */}
      <section className="py-20 bg-[#f8fafc]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto mb-16">
            <span className="text-xs font-bold text-blue-600 uppercase tracking-widest block mb-2">
              Customer Experiences
            </span>
            <h2 className="font-playfair text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
              What Our Clients Say About Us
            </h2>
            <p className="text-sm text-slate-500 mt-3 leading-relaxed">
              Real feedback from verified buyers and sellers who discovered a smoother way to trade cars.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            {testimonials.map((t, idx) => (
              <div 
                key={idx}
                className="bg-white border border-slate-200 rounded-3xl p-8 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow duration-300 relative"
              >
                <div>
                  <Quote className="w-8 h-8 text-blue-100 absolute top-6 right-6" />
                  
                  {/* Star Rating */}
                  <div className="flex items-center gap-1 mb-5">
                    {[...Array(t.rating)].map((_, i) => (
                      <Star key={i} className="w-4 h-4 fill-amber-400 text-amber-400" />
                    ))}
                  </div>

                  <p className="text-xs sm:text-sm text-slate-600 leading-relaxed italic mb-6">
                    &ldquo;{t.comment}&rdquo;
                  </p>
                </div>

                <div className="pt-5 border-t border-slate-100">
                  <h4 className="font-playfair font-bold text-base text-slate-900">
                    {t.name}
                  </h4>
                  <div className="flex items-center justify-between mt-1 text-[11px] text-slate-500">
                    <span>{t.role}</span>
                    <span className="font-medium text-slate-400">{t.location}</span>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* 5. Trust & Assurance Strip */}
      <section className="bg-slate-900 text-white py-14">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8 text-center md:text-left">
            <div className="flex flex-col md:flex-row items-center md:items-start gap-4">
              <div className="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center flex-shrink-0">
                <ShieldCheck className="w-6 h-6 text-blue-400" />
              </div>
              <div>
                <h4 className="font-playfair font-bold text-base text-white">Physical Inspection Guarantee</h4>
                <p className="text-xs text-slate-400 mt-1 font-normal leading-relaxed">
                  Every listed car is verified for clear chassis and mechanical integrity.
                </p>
              </div>
            </div>

            <div className="flex flex-col md:flex-row items-center md:items-start gap-4">
              <div className="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center flex-shrink-0">
                <Award className="w-6 h-6 text-blue-400" />
              </div>
              <div>
                <h4 className="font-playfair font-bold text-base text-white">Clear Documentation</h4>
                <p className="text-xs text-slate-400 mt-1 font-normal leading-relaxed">
                  Ownership titles, VIC history, and revenue licenses verified beforehand.
                </p>
              </div>
            </div>

            <div className="flex flex-col md:flex-row items-center md:items-start gap-4">
              <div className="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center flex-shrink-0">
                <Headphones className="w-6 h-6 text-blue-400" />
              </div>
              <div>
                <h4 className="font-playfair font-bold text-base text-white">Dedicated Sales Desk</h4>
                <p className="text-xs text-slate-400 mt-1 font-normal leading-relaxed">
                  Fast inquiries handling with direct seller contacts and WhatsApp handoffs.
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

    </div>
  );
}
