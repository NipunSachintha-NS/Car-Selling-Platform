import Link from 'next/link';
import { 
  ShieldCheck, 
  FileCheck2, 
  BadgePercent, 
  CarFront, 
  Wrench, 
  SearchCheck, 
  BatteryCharging, 
  Award,
  ArrowRight,
  PhoneCall,
  CheckCircle2
} from 'lucide-react';
import BannerPhoto from '@/components/BannerPhoto';

interface ServiceDetail {
  id: string;
  icon: typeof ShieldCheck;
  title: string;
  category: string;
  summary: string;
  highlights: string[];
  image: string;
}

const detailedServices: ServiceDetail[] = [
  {
    id: '01',
    icon: CarFront,
    title: 'Direct Vehicle Brokerage & Sourcing',
    category: 'Acquisitions',
    summary: 'Direct matching between verified private sellers and buyers, eliminating intermediary markups and unauthorized middlemen.',
    highlights: [
      'Certified title authentication and lien check',
      'Neutral escrow settlement coordination',
      'Pre-negotiated fair-market trade-in values',
    ],
    image: 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=1000&q=80',
  },
  {
    id: '02',
    icon: SearchCheck,
    title: '180-Point Physical & Engine Diagnosis',
    category: 'Inspection',
    summary: 'Comprehensive bumper-to-bumper physical examination executed by certified automotive engineers before any vehicle is approved.',
    highlights: [
      'Digital paint-depth scan to detect repainted panels',
      'OBD-II live computerized diagnostics for ECU fault logs',
      'Structural chassis alignment and flood damage verification',
    ],
    image: 'https://images.unsplash.com/photo-1771340012378-3c86cb649193?auto=format&fit=crop&w=1000&q=80',
  },
  {
    id: '03',
    icon: ShieldCheck,
    title: 'Comprehensive Vehicle Insurance',
    category: 'Protection',
    summary: 'Full accidental damage, natural disaster, and third-party liability coverage arranged through top Sri Lankan insurance underwriters.',
    highlights: [
      'Instant policy issuance before taking vehicle delivery',
      'Agreed-value full loss settlement options',
      '24/7 island-wide roadside recovery and towing support',
    ],
    image: 'https://images.unsplash.com/photo-1450133064473-71024230f91b?auto=format&fit=crop&w=1000&q=80',
  },
  {
    id: '04',
    icon: BadgePercent,
    title: 'Leasing & Structured Auto Credit',
    category: 'Finance',
    summary: 'Customized financing facilities through premier licensed commercial banks and financial institutions at competitive interest rates.',
    highlights: [
      'Financing coverage up to 80% of current market valuation',
      'Speedy same-day conditional approval workflows',
      'Flexible tenures extending from 2 to 7 years',
    ],
    image: 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=1000&q=80',
  },
  {
    id: '05',
    icon: FileCheck2,
    title: 'RMV Registration & Title Clearance',
    category: 'Documentation',
    summary: 'Complete handling of all bureaucratic Department of Motor Traffic (RMV) procedures, ownership transfers, and VIC updates.',
    highlights: [
      'Verification of absolute ownership and mortgage status',
      'Clearance of provincial revenue licensing arrears',
      'Express registration transfer documentation services',
    ],
    image: 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1000&q=80',
  },
  {
    id: '06',
    icon: BatteryCharging,
    title: 'Hybrid & EV Traction Battery Care',
    category: 'Maintenance',
    summary: 'Specialized health diagnostics, individual cell testing, and balance servicing for Japanese and European hybrid battery packs.',
    highlights: [
      'Cell internal resistance and State of Health (SOH) testing',
      'Inverter cooling system purge and cooling channel cleanout',
      'Individual battery module replacements and reconditioning',
    ],
    image: 'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1000&q=80',
  },
  {
    id: '07',
    icon: Award,
    title: 'Valuation & Auction Sheet Verification',
    category: 'Appraisals',
    summary: 'Verification of genuine Japanese auction sheets (USS, CAA, TAA) to identify rolled-back odometers or repaired auction grades.',
    highlights: [
      'Direct cross-check against authentic Japanese auction archives',
      'Odometer verification with verified export certificate records',
      'Certified current fair market assessment reports',
    ],
    image: 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=1000&q=80',
  },
  {
    id: '08',
    icon: Wrench,
    title: 'Extended Mechanical Breakdown Warranty',
    category: 'Warranty',
    summary: 'Reliable post-purchase warranties protecting critical drivetrain components against unexpected mechanical and electrical failures.',
    highlights: [
      'Coverage for engine blocks, automatic transmission, and steering racks',
      'Authorized workshop claims with genuine OEM spare parts',
      'Transferable policy coverage upon future vehicle resale',
    ],
    image: 'https://images.unsplash.com/photo-1580273916550-e323be2ae537?auto=format&fit=crop&w=1000&q=80',
  },
];

const processSteps = [
  {
    step: '01',
    title: 'Select or Request',
    desc: 'Pick an inspected vehicle from our inventory or specify your exact model and budget requirements.',
  },
  {
    step: '02',
    title: 'Engineering Inspection',
    desc: 'Review the verified 180-point diagnostics report or attend an in-person workshop check.',
  },
  {
    step: '03',
    title: 'Documentation & Finance',
    desc: 'We finalize banking lease facilities, RMV ownership transfer paperwork, and comprehensive insurance.',
  },
  {
    step: '04',
    title: 'Handover & Warranty',
    desc: 'Take delivery with full vehicle records, certified odometer readings, and active warranty protection.',
  },
];

export default function ServicesPage() {
  return (
    <main className="min-h-screen bg-background text-foreground font-sans pb-24">
      
      {/* 1. Header Banner */}
      <section className="bg-surface-section text-white py-20 lg:py-28 border-b border-border relative overflow-hidden">
        <BannerPhoto image="/images/services/car-workshop" position="70% 60%" />
        
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 [text-shadow:0_2px_14px_rgb(0_0_0/0.65)]">
          <div className="max-w-3xl">
            <div className="flex items-center gap-3 mb-3">
              <div className="w-8 h-0.5 bg-red-600" />
              <span className="text-[11px] font-bold uppercase tracking-[0.25em] text-white/85">
                End-To-End Automotive Solutions
              </span>
            </div>

            <h1 className="font-display text-4xl sm:text-6xl font-black tracking-tight text-white leading-tight">
              Our Professional Services<span className="text-brand">.</span>
            </h1>

            <p className="text-white/90 text-xs sm:text-sm mt-4 leading-relaxed max-w-2xl font-normal">
              Whether you are acquiring a verified Japanese hybrid, arranging credit facilities, or handling complex RMV documentation, AutoMart provides transparent end-to-end execution.
            </p>
          </div>
        </div>
      </section>

      {/* 2. Comprehensive Service Offerings */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div className="text-center max-w-2xl mx-auto mb-16">
          <span className="text-xs font-bold text-brand uppercase tracking-widest block mb-2">
            Automotive Capabilities
          </span>
          <h2 className="font-display text-3xl sm:text-4xl font-extrabold text-foreground tracking-tight">
            How We Assist You
          </h2>
          <p className="text-xs sm:text-sm text-muted-foreground mt-2">
            Every service is calibrated to ensure maximum buyer transparency and complete peace of mind.
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
          {detailedServices.map((svc) => {
            const Icon = svc.icon;
            return (
              <article
                key={svc.id}
                className="bg-card border border-border rounded-3xl overflow-hidden shadow-sm hover:shadow-xl hover:border-brand/40 transition-all duration-300 flex flex-col justify-between group"
              >
                <div>
                  {/* Service Image Banner */}
                  <div className="relative h-48 sm:h-56 w-full bg-muted overflow-hidden">
                    <img
                      src={svc.image}
                      alt={svc.title}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out brightness-90"
                    />
                    <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent" />
                    
                    <span className="absolute top-4 left-4 bg-black/80 backdrop-blur-md text-red-400 border border-white/10 text-[10px] font-bold tracking-wider uppercase px-3 py-1 rounded-full">
                      {svc.category}
                    </span>

                    <span className="absolute bottom-4 right-4 text-white/50 font-display font-black text-2xl">
                      {svc.id}
                    </span>
                  </div>

                  {/* Body Content */}
                  <div className="p-7">
                    <div className="flex items-center gap-3 mb-3">
                      <div className="w-10 h-10 rounded-xl bg-brand/10 text-brand flex items-center justify-center flex-shrink-0 group-hover:bg-red-600 group-hover:text-white transition-colors duration-300">
                        <Icon className="w-5 h-5" />
                      </div>
                      <h3 className="font-display text-xl font-bold text-foreground leading-snug group-hover:text-brand transition-colors">
                        {svc.title}
                      </h3>
                    </div>

                    <p className="text-xs text-muted-foreground leading-relaxed mt-3">
                      {svc.summary}
                    </p>

                    {/* Feature Highlights */}
                    <div className="mt-5 pt-5 border-t border-border space-y-2.5">
                      {svc.highlights.map((point, idx) => (
                        <div key={idx} className="flex items-start gap-2.5 text-xs text-foreground/80">
                          <CheckCircle2 className="w-4 h-4 text-emerald-400 flex-shrink-0 mt-0.5" />
                          <span>{point}</span>
                        </div>
                      ))}
                    </div>
                  </div>
                </div>

                <div className="px-7 pb-6 pt-2 border-t border-border flex items-center justify-between">
                  <Link
                    href="/contact"
                    className="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:text-brand uppercase tracking-wider transition-colors"
                  >
                    <span>Request Service</span>
                    <ArrowRight className="w-3.5 h-3.5" />
                  </Link>
                </div>
              </article>
            );
          })}
        </div>
      </section>

      {/* 3. The 4-Step Process Strip */}
      <section className="bg-card border-y border-border mt-24 py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto mb-16">
            <span className="text-xs font-bold text-brand uppercase tracking-widest block mb-2">
              Simple & Transparent
            </span>
            <h2 className="font-display text-3xl sm:text-4xl font-extrabold text-foreground tracking-tight">
              Our 4-Step Workflow
            </h2>
            <p className="text-xs sm:text-sm text-muted-foreground mt-2">
              From the initial inquiry to final handover, every milestone is monitored for your security.
            </p>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            {processSteps.map((step) => (
              <div 
                key={step.step}
                className="bg-muted border border-border rounded-3xl p-6 relative flex flex-col justify-between"
              >
                <div>
                  <span className="font-display text-3xl font-black text-brand/40 block mb-4">
                    {step.step}
                  </span>
                  <h4 className="font-display font-bold text-base text-foreground mb-2">
                    {step.title}
                  </h4>
                  <p className="text-xs text-muted-foreground leading-relaxed">
                    {step.desc}
                  </p>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* 4. Bottom Call-To-Action Card */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-20">
        <div className="bg-surface-section text-white rounded-[2.5rem] p-8 sm:p-14 border border-white/10 relative overflow-hidden shadow-2xl">
          <div className="absolute -bottom-10 -right-10 w-96 h-96 bg-red-600/20 rounded-full blur-[120px] pointer-events-none" />
          
          <div className="relative z-10 max-w-2xl space-y-4">
            <span className="text-xs font-bold text-brand uppercase tracking-widest block">
              Direct Service Desk
            </span>
            <h3 className="font-display text-3xl sm:text-4xl font-black text-white leading-tight">
              Need custom consultation for your vehicle?
            </h3>
            <p className="text-xs sm:text-sm text-muted-foreground leading-relaxed font-light">
              Speak directly with our automobile technicians and finance advisors to discuss leasing, inspections, or auction sheet audits.
            </p>

            <div className="pt-4 flex flex-wrap gap-4">
              <Link
                href="/contact"
                className="px-7 py-3.5 bg-gradient-to-r from-red-600 to-red-500 hover:from-red-500 hover:to-red-600 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-lg shadow-red-600/30 flex items-center gap-2"
              >
                <PhoneCall className="w-4 h-4" />
                <span>Contact Our Specialists</span>
              </Link>
              <Link
                href="/inventory"
                className="px-7 py-3.5 bg-white/5 hover:bg-white/10 border border-white/15 text-slate-200 hover:text-white text-xs font-semibold rounded-xl backdrop-blur-md transition-all flex items-center gap-2"
              >
                <span>Browse Vehicles First</span>
                <ArrowRight className="w-4 h-4" />
              </Link>
            </div>
          </div>
        </div>
      </section>

    </main>
  );
}