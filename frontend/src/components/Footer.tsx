'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { isStandalonePage } from '@/lib/site-chrome';
import { 
  Car, 
  Phone, 
  Mail, 
  MapPin, 
  Clock, 
  ArrowUpRight, 
  Lock,
} from 'lucide-react';

export default function Footer() {
  const pathname = usePathname();
  const currentYear = new Date().getFullYear();

  // Hide footer inside the admin ERP workspace
  if (isStandalonePage(pathname)) {
    return null;
  }

  return (
    <footer className="bg-surface-section border-t border-border text-muted-foreground font-sans text-xs select-none">
      
      {/* Upper Main Footer Grid */}
      {/* Same width and padding as the navbar, so both line up on the left and right. */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-12">
        {/* Spread across the full width: brand on the left, the last column ends at the right edge. */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-10 lg:flex lg:justify-between lg:gap-12">
          
          {/* Col 1: Brand & Philosophy */}
          <div className="space-y-4 sm:col-span-2 lg:max-w-sm">
            <Link href="/" className="inline-flex items-center gap-2">
              <span className="font-display text-2xl font-black text-white tracking-wider">
                Auto<span className="text-brand">Mart</span>
              </span>
              <span className="text-[9px] font-sans font-bold bg-muted text-muted-foreground px-1.5 py-0.5 rounded border border-white/5">
                SHOWROOM
              </span>
            </Link>

            <p className="text-muted-foreground leading-relaxed text-xs">
              Sri Lanka&apos;s premier destination for inspected Japanese and European luxury imports. 
              Delivering verified mileage, RMV title certainty, and end-to-end aftercare since 2018.
            </p>

          </div>

          {/* Col 2: Navigation Links */}
          <div className="space-y-3">
            <span className="text-[11px] font-bold text-white uppercase tracking-wider block">
              Quick Links
            </span>
            <ul className="space-y-2.5">
              <li>
                <Link href="/" className="hover:text-brand transition flex items-center gap-1.5">
                  <span>Home</span>
                </Link>
              </li>
              <li>
                <Link href="/inventory" className="hover:text-brand transition flex items-center gap-1.5">
                  <span>Inventory</span>
                </Link>
              </li>
              <li>
                <Link href="/services" className="hover:text-brand transition flex items-center gap-1.5">

                  <span>Services</span>
                </Link>
              </li>
              <li>
                <Link href="/contact" className="hover:text-brand transition flex items-center gap-1.5">
                  <span>Contact</span>
                </Link>
              </li>
            </ul>
          </div>

          {/* Col 3: Operational Showrooms */}
          <div className="space-y-3">
            <span className="text-[11px] font-bold text-white uppercase tracking-wider block">
              Showrooms &amp; Hubs
            </span>
            <div className="space-y-3 text-xs">
              <div className="flex items-start gap-2.5">
                <MapPin className="w-4 h-4 text-brand mt-0.5 flex-shrink-0" />
                <div>
                  <span className="font-semibold text-white block">Colombo Flagship Yard</span>
                  <span className="text-[11px] text-muted-foreground leading-snug block">
                    No. 428 Baseline Road, Colombo 09, Sri Lanka
                  </span>
                </div>
              </div>

              <div className="flex items-start gap-2.5">
                <MapPin className="w-4 h-4 text-brand mt-0.5 flex-shrink-0" />
                <div>
                  <span className="font-semibold text-white block">Kandy Delivery Center</span>
                  <span className="text-[11px] text-muted-foreground leading-snug block">
                    William Gopallawa Mawatha, Kandy
                  </span>
                </div>
              </div>

              <div className="flex items-center gap-2.5 pt-1 text-[11px] text-muted-foreground">
                <Clock className="w-4 h-4 text-muted-foreground flex-shrink-0" />
                <span>Mon &ndash; Sat: 8:30 AM &ndash; 6:30 PM (Sun by appt)</span>
              </div>
            </div>
          </div>

          {/* Col 4: Direct Desk & Staff Portal */}
          <div className="space-y-3">
            <span className="text-[11px] font-bold text-white uppercase tracking-wider block">
              Direct Contact
            </span>
            <div className="space-y-2 text-xs">
              <a 
                href="tel:+94112345678" 
                className="flex items-center gap-2.5 hover:text-white transition group"
              >
                <div className="w-7 h-7 rounded-lg bg-muted border border-white/5 flex items-center justify-center text-brand group-hover:bg-red-600 group-hover:text-white transition">
                  <Phone className="w-3.5 h-3.5" />
                </div>
                <span>+94 (11) 234-5678</span>
              </a>

              <a 
                href="mailto:inquiries@automart.lk" 
                className="flex items-center gap-2.5 hover:text-white transition group"
              >
                <div className="w-7 h-7 rounded-lg bg-muted border border-white/5 flex items-center justify-center text-brand group-hover:bg-red-600 group-hover:text-white transition">
                  <Mail className="w-3.5 h-3.5" />
                </div>
                <span>inquiries@automart.lk</span>
              </a>
            </div>

            {/* Operator Portal Link */}
            <div className="pt-3">
              <Link 
                href="/admin/login" 
                className="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-muted hover:bg-surface-raised text-muted-foreground hover:text-white border border-white/5 transition text-[11px]"
              >
                <Lock className="w-3.5 h-3.5 text-brand" />
                <span>Staff ERP Portal</span>
                <ArrowUpRight className="w-3 h-3 text-muted-foreground" />
              </Link>
            </div>
          </div>

        </div>
      </div>

      {/* Bottom Legal Sub-bar */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="border-t border-border py-6 flex flex-col items-center justify-center gap-2 text-center text-[11px] text-muted-foreground">
          <div className="flex items-center gap-1.5">
            <Car className="w-3.5 h-3.5 text-brand" />
            <span>&copy; {currentYear} AutoMart (Pvt) Ltd. All rights reserved.</span>
          </div>

          <div className="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-[10px]">
            <span>Verified Valuation Standard</span>
            <span>&bull;</span>
            <span>Colombo &bull; Kandy &bull; Kurunegala</span>
            <span>&bull;</span>
            <span className="text-muted-foreground">Powered by AutoMart ERP v2.4</span>
          </div>
        </div>
      </div>

    </footer>
  );
}