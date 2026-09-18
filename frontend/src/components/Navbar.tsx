'use client';

import { useState } from 'react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { Car, Menu, X } from 'lucide-react';

export default function Navbar() {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const pathname = usePathname();

  const leftLinks = [
    { name: 'Home', href: '/' },
    { name: 'Inventory', href: '/inventory' },
  ];

  const rightLinks = [
    { name: 'Services', href: '/services' },
    { name: 'Contact', href: '/contact' },
  ];

  const isLinkActive = (href: string) => {
    if (href === '/') return pathname === '/';
    return pathname.startsWith(href);
  };

  return (
    <header className="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200 font-poppins">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex items-center justify-between h-20">
          
          {/* Left Navigation Links */}
          <nav className="hidden md:contents">
            {leftLinks.map((link) => {
              const active = isLinkActive(link.href);
              return (
                <Link
                  key={link.name}
                  href={link.href}
                  className={`text-base lg:text-lg font-medium tracking-wide transition-colors duration-150 ${
                    active
                      ? 'text-red-600 font-semibold'
                      : 'text-slate-600 hover:text-red-600'
                  }`}
                >
                  {link.name}
                </Link>
              );
            })}
          </nav>

          {/* Centered Brand Logo */}
          <div className="flex-shrink-0 flex items-center justify-center">
            <Link href="/" className="flex items-center gap-2.5 group">
              <div className="w-10 h-10 rounded-2xl bg-red-600 flex items-center justify-center shadow-md shadow-red-500/20 group-hover:scale-105 transition-transform">
                <Car className="w-5 h-5 text-white" />
              </div>
              <div className="text-center sm:text-left">
                <span className="font-playfair text-2xl font-black tracking-tight text-slate-900 block leading-none">
                  AUTO<span className="text-red-600">MART</span>
                </span>
                <span className="font-poppins text-[9px] font-semibold text-slate-400 uppercase tracking-widest block mt-1">
                  Car Selling Platform
                </span>
              </div>
            </Link>
          </div>

          {/* Right Navigation Links */}
          <nav className="hidden md:contents">
            {rightLinks.map((link) => {
              const active = isLinkActive(link.href);
              return (
                <Link
                  key={link.name}
                  href={link.href}
                  className={`text-base lg:text-lg font-medium tracking-wide transition-colors duration-150 ${
                    active
                      ? 'text-red-600 font-semibold'
                      : 'text-slate-600 hover:text-red-600'
                  }`}
                >
                  {link.name}
                </Link>
              );
            })}

          </nav>

          {/* Mobile Hamburger Button */}
          <div className="flex md:hidden">
            <button
              onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
              className="p-2 rounded-xl text-slate-600 hover:text-red-600 hover:bg-red-50 transition"
              aria-label="Toggle menu"
            >
              {mobileMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
            </button>
          </div>

        </div>
      </div>

      {/* Mobile Drawer Menu */}
      {mobileMenuOpen && (
        <div className="md:hidden border-t border-slate-100 bg-white px-4 pt-3 pb-6 space-y-3 font-poppins">
          <div className="space-y-1">
            {[...leftLinks, ...rightLinks].map((link) => (
              <Link
                key={link.name}
                href={link.href}
                onClick={() => setMobileMenuOpen(false)}
                aria-current={isLinkActive(link.href) ? 'page' : undefined}
                className={`block px-3 py-2.5 rounded-xl text-lg font-medium transition ${
                  isLinkActive(link.href)
                    ? 'bg-red-50 text-red-600 font-semibold'
                    : 'text-slate-700 hover:bg-red-50 hover:text-red-600'
                }`}
              >
                {link.name}
              </Link>
            ))}
          </div>

        </div>
      )}
    </header>
  );
}
