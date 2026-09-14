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
  MessageSquare, 
  ShieldCheck, 
  Car,
  FileText
} from 'lucide-react';
import VehicleGallery from './VehicleGallery';
import InquiryForm from './InquiryForm';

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
    <main className="min-h-screen bg-[#f8fafc] text-slate-900 font-poppins pb-24">
      
      {/* Top Breadcrumb Bar */}
      <div className="bg-white border-b border-slate-200">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between">
          <Link
            href="/inventory"
            className="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-red-600 transition"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Back to Inventory</span>
          </Link>
          <span className="text-xs font-bold text-slate-400 uppercase tracking-widest">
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
            <div className="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm">
              <div className="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-100">
                <div>
                  <div className="flex items-center gap-2 mb-1.5">
                    <span className="text-xs font-bold text-red-600 uppercase tracking-wider">{vehicle.brand}</span>
                    <span className="text-slate-300">&bull;</span>
                    <span className="text-xs font-medium text-slate-500">{vehicle.model}</span>
                  </div>
                  <h1 className="font-playfair text-2xl sm:text-4xl font-extrabold text-slate-900">
                    {vehicle.title}
                  </h1>
                  <div className="flex items-center gap-1.5 text-xs text-slate-500 mt-2">
                    <MapPin className="w-3.5 h-3.5 text-slate-400" />
                    <span>Location: <strong>{vehicle.location}</strong></span>
                  </div>
                </div>

                <div className="text-left sm:text-right">
                  <span className="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-tight">
                    Direct Asking Price
                  </span>
                  <span className="font-playfair text-3xl font-black text-red-600">
                    LKR {(vehicle.price / 100000).toFixed(2)} Lakhs
                  </span>
                  <span className="text-[11px] font-medium text-slate-400 block mt-0.5">
                    Rs. {Number(vehicle.price).toLocaleString()}
                  </span>
                </div>
              </div>

              {/* Primary Key Specifications Bar */}
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 py-6 border-b border-slate-100">
                <div className="p-4 bg-slate-50 rounded-2xl">
                  <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Mileage</span>
                  <span className="text-sm font-bold text-slate-800 mt-1 flex items-center gap-1.5">
                    <Gauge className="w-4 h-4 text-red-600" />
                    {vehicle.mileage.toLocaleString()} km
                  </span>
                </div>

                <div className="p-4 bg-slate-50 rounded-2xl">
                  <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Powertrain</span>
                  <span className="text-sm font-bold text-slate-800 mt-1 flex items-center gap-1.5">
                    <Fuel className="w-4 h-4 text-red-600" />
                    {vehicle.fuel_type}
                  </span>
                </div>

                <div className="p-4 bg-slate-50 rounded-2xl">
                  <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Year</span>
                  <span className="text-sm font-bold text-slate-800 mt-1 flex items-center gap-1.5">
                    <Calendar className="w-4 h-4 text-red-600" />
                    {vehicle.manufacture_year}
                  </span>
                </div>

                <div className="p-4 bg-slate-50 rounded-2xl">
                  <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Gearbox</span>
                  <span className="text-sm font-bold text-slate-800 mt-1 flex items-center gap-1.5">
                    <Settings className="w-4 h-4 text-red-600" />
                    {vehicle.transmission}
                  </span>
                </div>
              </div>

              {/* Extended Technical Specs Table */}
              <div className="py-6 border-b border-slate-100">
                <h3 className="font-playfair text-lg font-bold text-slate-900 mb-4 flex items-center gap-2">
                  <Car className="w-5 h-5 text-red-600" />
                  <span>Technical Specifications</span>
                </h3>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-3 text-xs">
                  <div className="flex justify-between py-2 border-b border-slate-100">
                    <span className="text-slate-500 font-medium">Body Type</span>
                    <span className="font-semibold text-slate-900">{vehicle.body_type || 'Sedan'}</span>
                  </div>
                  <div className="flex justify-between py-2 border-b border-slate-100">
                    <span className="text-slate-500 font-medium">Displacement</span>
                    <span className="font-semibold text-slate-900">{vehicle.engine_capacity_cc || '1500'} CC</span>
                  </div>
                  <div className="flex justify-between py-2 border-b border-slate-100">
                    <span className="text-slate-500 font-medium">Registration Status</span>
                    <span className="font-semibold text-slate-900">{vehicle.status}</span>
                  </div>
                  <div className="flex justify-between py-2 border-b border-slate-100">
                    <span className="text-slate-500 font-medium">Inspection Status</span>
                    <span className="font-semibold text-emerald-600 flex items-center gap-1">
                      <CheckCircle2 className="w-3.5 h-3.5" /> Certified Clean
                    </span>
                  </div>
                </div>
              </div>

              {/* Seller Notes & Description */}
              <div className="py-6 border-b border-slate-100">
                <h3 className="font-playfair text-lg font-bold text-slate-900 mb-3 flex items-center gap-2">
                  <FileText className="w-5 h-5 text-red-600" />
                  <span>Vehicle Overview &amp; History</span>
                </h3>
                <p className="text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line font-normal">
                  {vehicle.description || 'Verified unit with authentic mileage records, original documentation, and clear transfer titles ready for immediate handover.'}
                </p>
              </div>

              {/* Equipment & Features */}
              {vehicle.features && vehicle.features.length > 0 && (
                <div className="pt-6">
                  <h3 className="font-playfair text-lg font-bold text-slate-900 mb-4">
                    Features &amp; Installed Options
                  </h3>
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    {vehicle.features.map((feat, idx) => (
                      <div key={idx} className="flex items-center gap-2 text-xs font-medium text-slate-700 bg-slate-50 px-3 py-2 rounded-xl">
                        <CheckCircle2 className="w-4 h-4 text-red-600 flex-shrink-0" />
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
            <div className="bg-white border border-slate-200/90 rounded-3xl p-7 shadow-sm">
              <div className="mb-6">
                <span className="text-[10px] font-bold text-red-600 uppercase tracking-widest block mb-1">
                  Schedule an Inspection
                </span>
                <h3 className="font-playfair text-xl font-bold text-slate-900">
                  Book a Viewing
                </h3>
                <p className="text-xs text-slate-500 mt-1">
                  Submit your contact details and our manager will arrange an on-site mechanical inspection.
                </p>
              </div>

              <InquiryForm vehicleId={vehicle.id} vehicleTitle={vehicle.title} />
            </div>

            {/* Assurance Card */}
            <div className="bg-[#0b0c10] text-white border border-white/10 rounded-3xl p-6 space-y-4 shadow-xl">
              <span className="text-[10px] font-bold text-red-500 uppercase tracking-widest block">
                AutoMart Inspection Seal
              </span>

              <div className="flex items-start gap-3">
                <ShieldCheck className="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" />
                <p className="text-[11px] text-slate-300 leading-snug">
                  Chassis and original odometer verified. Any third-party inspection center welcomed.
                </p>
              </div>

              <div className="flex items-start gap-3">
                <CheckCircle2 className="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" />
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
