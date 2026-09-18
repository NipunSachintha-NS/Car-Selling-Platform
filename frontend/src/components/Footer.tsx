'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { 
  Car, 
  Phone, 
  Mail, 
  MapPin, 
  Clock, 
  ShieldCheck, 
  ArrowUpRight, 
  Lock,
  ChevronRight
} from 'lucide-react';

export default function Footer() {
  const pathname = usePathname();
  const currentYear = new Date().getFullYear();

  // Hide footer inside the admin ERP workspace
  if (pathname?.startsWith('/admin')) {
    return null;
  }

  return (
    <footer className="bg-[#08090d] border-t border-[#181a24] text-slate-400 font-poppins text-xs select-none">
      
      {/* Upper Main Footer Grid */}
      <div className="max-w-7xl mx-auto px-6 sm:px-10 py-16">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10">
          
          {/* Col 1: Brand & Philosophy (4 cols) */}
          <div className="lg:col-span-4 space-y-4">
            <Link href="/" className="inline-flex items-center gap-2">
              <span className="font-playfair text-2xl font-black text-white tracking-wider">
                Auto<span className="text-red-600">Mart</span>
              </span>
              <span className="text-[9px] font-poppins font-bold bg-[#141620] text-slate-400 px-1.5 py-0.5 rounded border border-white/5">
                SHOWROOM
              </span>
            </Link>

            <p className="text-slate-400 leading-relaxed text-xs pr-4">
              Sri Lanka&apos;s premier destination for inspected Japanese and European luxury imports. 
              Delivering verified mileage, RMV title certainty, and end-to-end aftercare since 2018.
            </p>

            <div className="pt-2 flex items-center gap-3">
              <div className="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#10121a] border border-white/5 text-[11px] text-slate-300">
                <ShieldCheck className="w-4 h-4 text-emerald-400" />
                <span>150-Point Certified Inspection</span>
              </div>
            </div>
          </div>

          {/* Col 2: Navigation Links (2 cols) */}
          <div className="lg:col-span-2 space-y-3">
            <span className="text-[11px] font-bold text-white uppercase tracking-wider block">
              Navigation
            </span>
            <ul className="space-y-2.5">
              <li>
                <Link href="/" className="hover:text-red-400 transition flex items-center gap-1.5">
                  <ChevronRight className="w-3 h-3 text-slate-600" />
                  <span>Home</span>
                </Link>
              </li>
              <li>
                <Link href="/inventory" className="hover:text-red-400 transition flex items-center gap-1.5">
                  <ChevronRight className="w-3 h-3 text-slate-600" />
                  <span>Inventory</span>
                </Link>
              </li>
              <li>
                <Link href="/services" className="hover:text-red-400 transition flex items-center gap-1.5">
                  <ChevronRight className="w-3 h-3 text-slate-600" />
                  <span>Services</span>
                </Link>
              </li>
              <li>
                <Link href="/contact" className="hover:text-red-400 transition flex items-center gap-1.5">
                  <ChevronRight className="w-3 h-3 text-slate-600" />
                  <span>Contact</span>
                </Link>
              </li>
            </ul>
          </div>

          {/* Col 3: Operational Showrooms (3 cols) */}
          <div className="lg:col-span-3 space-y-3">
            <span className="text-[11px] font-bold text-white uppercase tracking-wider block">
              Showrooms &amp; Hubs
            </span>
            <div className="space-y-3 text-xs">
              <div className="flex items-start gap-2.5">
                <MapPin className="w-4 h-4 text-red-500 mt-0.5 flex-shrink-0" />
                <div>
                  <span className="font-semibold text-white block">Colombo Flagship Yard</span>
                  <span className="text-[11px] text-slate-400 leading-snug block">
                    No. 428 Baseline Road, Colombo 09, Sri Lanka
                  </span>
                </div>
              </div>

              <div className="flex items-start gap-2.5">
                <MapPin className="w-4 h-4 text-red-500 mt-0.5 flex-shrink-0" />
                <div>
                  <span className="font-semibold text-white block">Kandy Delivery Center</span>
                  <span className="text-[11px] text-slate-400 leading-snug block">
                    William Gopallawa Mawatha, Kandy
                  </span>
                </div>
              </div>

              <div className="flex items-center gap-2.5 pt-1 text-[11px] text-slate-400">
                <Clock className="w-4 h-4 text-slate-500 flex-shrink-0" />
                <span>Mon &ndash; Sat: 8:30 AM &ndash; 6:30 PM (Sun by appt)</span>
              </div>
            </div>
          </div>

          {/* Col 4: Direct Desk & Staff Portal (3 cols) */}
          <div className="lg:col-span-3 space-y-3">
            <span className="text-[11px] font-bold text-white uppercase tracking-wider block">
              Direct Contact
            </span>
            <div className="space-y-2 text-xs">
              <a 
                href="tel:+94112345678" 
                className="flex items-center gap-2.5 hover:text-white transition group"
              >
                <div className="w-7 h-7 rounded-lg bg-[#141620] border border-white/5 flex items-center justify-center text-red-500 group-hover:bg-red-600 group-hover:text-white transition">
                  <Phone className="w-3.5 h-3.5" />
                </div>
                <span>+94 (11) 234-5678</span>
              </a>

              <a 
                href="mailto:inquiries@automart.lk" 
                className="flex items-center gap-2.5 hover:text-white transition group"
              >
                <div className="w-7 h-7 rounded-lg bg-[#141620] border border-white/5 flex items-center justify-center text-red-500 group-hover:bg-red-600 group-hover:text-white transition">
                  <Mail className="w-3.5 h-3.5" />
                </div>
                <span>inquiries@automart.lk</span>
              </a>
            </div>

            {/* Operator Portal Link */}
            <div className="pt-3">
              <Link 
                href="/admin" 
                className="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-[#12141c] hover:bg-[#1a1c27] text-slate-400 hover:text-white border border-white/5 transition text-[11px]"
              >
                <Lock className="w-3.5 h-3.5 text-red-500" />
                <span>Staff ERP Portal</span>
                <ArrowUpRight className="w-3 h-3 text-slate-500" />
              </Link>
            </div>
          </div>

        </div>
      </div>

      {/* Bottom Legal Sub-bar */}
      <div className="border-t border-[#13151f] bg-[#050608]">
        <div className="max-w-7xl mx-auto px-6 sm:px-10 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-slate-500">
          <div className="flex items-center gap-1.5">
            <Car className="w-3.5 h-3.5 text-red-600" />
            <span>&copy; {currentYear} AutoMart (Pvt) Ltd. All rights reserved.</span>
          </div>

          <div className="flex items-center gap-5 text-[10px]">
            <span>Verified Valuation Standard</span>
            <span>&bull;</span>
            <span>Colombo &bull; Kandy &bull; Kurunegala</span>
            <span>&bull;</span>
            <span className="text-slate-400">Powered by AutoMart ERP v2.4</span>
          </div>
        </div>
      </div>

    </footer>
  );
}