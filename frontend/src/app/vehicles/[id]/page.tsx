import Link from 'next/link';
import { notFound } from 'next/navigation';
import { apiUrl } from '@/lib/api';
import { 
  ArrowLeft, 
  Gauge, 
  Fuel, 
  Calendar, 
  Settings, 
  MapPin, 
  CheckCircle2, 
  CreditCard,
  MessageSquare, 
  ShieldCheck, 
  Car,
  FileText
} from 'lucide-react';
import VehicleGallery from './VehicleGallery';
import InquiryForm from './InquiryForm';
import CardMarks from '@/components/CardMarks';
import { formatLakhs } from '@/lib/catalog';

interface VehicleDetail {
  id: number;
  title: string;
  brand: string;
  model: string;
  manufacture_year: number;
  price: number;
  mileage: number;
  fuel_type: string;
  transmission: string;
  engine_capacity_cc?: number;
  body_type?: string;
  location: string;
  description: string;
  features?: string[];
  primary_image_url: string;
  gallery_images?: string[];
  status: string;
}

async function getVehicle(id: string): Promise<VehicleDetail | null> {
  try {
    const res = await fetch(apiUrl(`/api/vehicles/${id}`), {
      cache: 'no-store',
    });
    if (!res.ok) return null;
    const json = await res.json();
    return json.data || null;
  } catch (err) {
    console.error('Failed to fetch vehicle:', err);
    return null;
  }
}

export default async function VehicleDetailPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const resolvedParams = await params;
  const vehicle = await getVehicle(resolvedParams.id);

  if (!vehicle) {
    notFound();
  }

  const waMessage = encodeURIComponent(
    `Hello AutoMart, I am inquiring about the ${vehicle.title} (LKR ${(vehicle.price / 100000).toFixed(2)} Lakhs) listed with ID #${vehicle.id}. Is it available for an inspection?`
  );
  const waUrl = `https://wa.me/94771234567?text=${waMessage}`;

  return (
    <main className="min-h-screen bg-background text-foreground font-sans pb-24">
      
      {/* Top Breadcrumb Bar */}
      <div className="bg-card border-b border-border">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between">
          <Link
            href="/inventory"
            className="inline-flex items-center gap-2 text-xs font-semibold text-muted-foreground hover:text-brand transition"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Back to Inventory</span>
          </Link>
          <span className="text-xs font-bold text-muted-foreground uppercase tracking-widest">
            Stock Ref #{vehicle.id.toString().padStart(4, '0')}
          </span>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
          
          {/* Left Column: Gallery & In-Depth Specs (8 cols) */}
          <div className="lg:col-span-8 space-y-8">
            
            {/* Gallery Component */}
            <VehicleGallery
              primaryImage={vehicle.primary_image_url}
              galleryImages={vehicle.gallery_images}
              title={vehicle.title}
            />

            {/* Vehicle Title & Header Details */}
            <div className="bg-card border border-border rounded-3xl p-6 sm:p-8 shadow-sm">
              <div className="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-border">
                <div>
                  <div className="flex items-center gap-2 mb-1.5">
                    <span className="text-xs font-bold text-brand uppercase tracking-wider">{vehicle.brand}</span>
                    <span className="text-slate-300">&bull;</span>
                    <span className="text-xs font-medium text-muted-foreground">{vehicle.model}</span>
                  </div>
                  <h1 className="font-display text-2xl sm:text-4xl font-extrabold text-foreground">
                    {vehicle.title}
                  </h1>
                  <div className="flex items-center gap-1.5 text-xs text-muted-foreground mt-2">
                    <MapPin className="w-3.5 h-3.5 text-muted-foreground" />
                    <span>Location: <strong>{vehicle.location}</strong></span>
                  </div>
                </div>

                <div className="text-left sm:text-right">
                  <span className="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block leading-tight">
                    Direct Asking Price
                  </span>
                  <span className="font-sans text-3xl font-bold text-brand">
                    LKR {(vehicle.price / 100000).toFixed(2)} Lakhs
                  </span>
                  <span className="text-[11px] font-medium text-muted-foreground block mt-0.5">
                    Rs. {Number(vehicle.price).toLocaleString()}
                  </span>
                </div>
              </div>

              {/* Primary Key Specifications Bar */}
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 py-6 border-b border-border">
                <div className="p-4 bg-muted rounded-2xl">
                  <span className="text-[10px] font-bold text-muted-foreground uppercase tracking-wider block">Mileage</span>
                  <span className="text-sm font-bold text-foreground mt-1 flex items-center gap-1.5">
                    <Gauge className="w-4 h-4 text-brand" />
                    {vehicle.mileage.toLocaleString()} km
                  </span>
                </div>

                <div className="p-4 bg-muted rounded-2xl">
                  <span className="text-[10px] font-bold text-muted-foreground uppercase tracking-wider block">Powertrain</span>
                  <span className="text-sm font-bold text-foreground mt-1 flex items-center gap-1.5">
                    <Fuel className="w-4 h-4 text-brand" />
                    {vehicle.fuel_type}
                  </span>
                </div>

                <div className="p-4 bg-muted rounded-2xl">
                  <span className="text-[10px] font-bold text-muted-foreground uppercase tracking-wider block">Year</span>
                  <span className="text-sm font-bold text-foreground mt-1 flex items-center gap-1.5">
                    <Calendar className="w-4 h-4 text-brand" />
                    {vehicle.manufacture_year}
                  </span>
                </div>

                <div className="p-4 bg-muted rounded-2xl">
                  <span className="text-[10px] font-bold text-muted-foreground uppercase tracking-wider block">Gearbox</span>
                  <span className="text-sm font-bold text-foreground mt-1 flex items-center gap-1.5">
                    <Settings className="w-4 h-4 text-brand" />
                    {vehicle.transmission}
                  </span>
                </div>
              </div>

              {/* Extended Technical Specs Table */}
              <div className="py-6 border-b border-border">
                <h3 className="font-display text-lg font-bold text-foreground mb-4 flex items-center gap-2">
                  <Car className="w-5 h-5 text-brand" />
                  <span>Technical Specifications</span>
                </h3>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-3 text-xs">
                  <div className="flex justify-between py-2 border-b border-border">
                    <span className="text-muted-foreground font-medium">Body Type</span>
                    <span className="font-semibold text-foreground">{vehicle.body_type || 'Sedan'}</span>
                  </div>
                  <div className="flex justify-between py-2 border-b border-border">
                    <span className="text-muted-foreground font-medium">Displacement</span>
                    <span className="font-semibold text-foreground">{vehicle.engine_capacity_cc || '1500'} CC</span>
                  </div>
                  <div className="flex justify-between py-2 border-b border-border">
                    <span className="text-muted-foreground font-medium">Registration Status</span>
                    <span className="font-semibold text-foreground">{vehicle.status}</span>
                  </div>
                  <div className="flex justify-between py-2 border-b border-border">
                    <span className="text-muted-foreground font-medium">Inspection Status</span>
                    <span className="font-semibold text-emerald-400 flex items-center gap-1">
                      <CheckCircle2 className="w-3.5 h-3.5" /> Certified Clean
                    </span>
                  </div>
                </div>
              </div>

              {/* Seller Notes & Description */}
              <div className="py-6 border-b border-border">
                <h3 className="font-display text-lg font-bold text-foreground mb-3 flex items-center gap-2">
                  <FileText className="w-5 h-5 text-brand" />
                  <span>Vehicle Overview &amp; History</span>
                </h3>
                <p className="text-xs sm:text-sm text-muted-foreground leading-relaxed whitespace-pre-line font-normal">
                  {vehicle.description || 'Verified unit with authentic mileage records, original documentation, and clear transfer titles ready for immediate handover.'}
                </p>
              </div>

              {/* Equipment & Features */}
              {vehicle.features && vehicle.features.length > 0 && (
                <div className="pt-6">
                  <h3 className="font-display text-lg font-bold text-foreground mb-4">
                    Features &amp; Installed Options
                  </h3>
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    {vehicle.features.map((feat, idx) => (
                      <div key={idx} className="flex items-center gap-2 text-xs font-medium text-foreground/80 bg-muted px-3 py-2 rounded-xl">
                        <CheckCircle2 className="w-4 h-4 text-brand flex-shrink-0" />
                        <span>{feat}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}

            </div>

          </div>

          {/* Right Column: Inquiries, WhatsApp & Buyer Assurances (4 cols) */}
          <div className="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
            
            {/* Buy by card */}
            <div className="bg-surface-raised border border-border rounded-3xl p-6">
              <span className="text-sm text-muted-foreground">Price</span>
              <p className="text-2xl font-bold">{formatLakhs(vehicle.price)}</p>
              {vehicle.status === 'Available' ? (
                <>
                  <Link
                    href={`/checkout/${vehicle.id}`}
                    className="mt-4 flex h-13 w-full items-center justify-center gap-2 rounded-2xl bg-brand-strong text-base font-bold text-white transition-colors hover:bg-red-700"
                  >
                    <CreditCard className="h-5 w-5" /> Buy now
                  </Link>
                  <div className="mt-4 flex items-center justify-between gap-3 text-xs text-muted-foreground">
                    <span>Secure card payment by PayHere</span>
                    <CardMarks />
                  </div>
                </>
              ) : (
                <p className="mt-4 rounded-2xl bg-muted py-3.5 text-center font-bold">
                  {vehicle.status === 'Sold' ? 'This car has been sold' : 'This car is reserved'}
                </p>
              )}
            </div>

            {/* Quick WhatsApp Chat Button */}
            <a
              href={waUrl}
              target="_blank"
              rel="noopener noreferrer"
              className="w-full py-4 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold uppercase tracking-wider rounded-2xl shadow-xl shadow-emerald-600/25 transition-all flex items-center justify-center gap-2.5"
            >
              <MessageSquare className="w-4 h-4" />
              <span>Inquire on WhatsApp</span>
            </a>

            {/* Inquiry Card Form */}
            <div className="bg-card border border-border rounded-3xl p-7 shadow-sm">
              <div className="mb-6">
                <span className="text-[10px] font-bold text-brand uppercase tracking-widest block mb-1">
                  Schedule an Inspection
                </span>
                <h3 className="font-display text-xl font-bold text-foreground">
                  Book a Viewing
                </h3>
                <p className="text-xs text-muted-foreground mt-1">
                  Submit your contact details and our manager will arrange an on-site mechanical inspection.
                </p>
              </div>

              <InquiryForm vehicleId={vehicle.id} vehicleTitle={vehicle.title} />
            </div>

            {/* Assurance Card */}
            <div className="bg-surface-section text-white border border-white/10 rounded-3xl p-6 space-y-4 shadow-xl">
              <span className="text-[10px] font-bold text-brand uppercase tracking-widest block">
                AutoMart Inspection Seal
              </span>

              <div className="flex items-start gap-3">
                <ShieldCheck className="w-5 h-5 text-brand flex-shrink-0 mt-0.5" />
                <p className="text-[11px] text-slate-300 leading-snug">
                  Chassis and original odometer verified. Any third-party inspection center welcomed.
                </p>
              </div>

              <div className="flex items-start gap-3">
                <CheckCircle2 className="w-5 h-5 text-brand flex-shrink-0 mt-0.5" />
                <p className="text-[11px] text-slate-300 leading-snug">
                  Transfer documents pre-checked with no outstanding financial liens or taxes.
                </p>
              </div>
            </div>

          </div>

        </div>
      </div>
    </main>
  );
}
