'use client';

import { useState } from 'react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { CircleUser, Menu, X } from 'lucide-react';
import Logo from '@/components/Logo';
import { useCustomer } from '@/lib/customer';

const links = [
  { name: 'Home', href: '/' },
  { name: 'Inventory', href: '/inventory' },
  { name: 'Services', href: '/services' },
  { name: 'Contact', href: '/contact' },
];

export default function Navbar() {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const pathname = usePathname();
  const customer = useCustomer();

  const isLinkActive = (href: string) => (href === '/' ? pathname === '/' : pathname.startsWith(href));

  return (
    <header className="sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur-md">
      <div className="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
        <Logo />

        <nav aria-label="Main" className="ml-6 hidden items-center gap-1 md:flex">
          {links.map((link) => (
            <Link
              key={link.name}
              href={link.href}
              aria-current={isLinkActive(link.href) ? 'page' : undefined}
              className="rounded-md px-3 py-2 text-sm font-medium text-foreground/75 transition-colors hover:bg-white/5 hover:text-foreground aria-[current=page]:text-brand"
            >
              {link.name}
            </Link>
          ))}
        </nav>

        <Link
          href="/login"
          aria-label={customer ? `Account: ${customer.user.name}` : 'Sign in'}
          className="ml-auto inline-flex h-9 items-center gap-1.5 rounded-lg px-1 text-sm font-medium text-foreground/75 hover:text-foreground sm:px-2"
        >
          <CircleUser className="h-5 w-5" aria-hidden="true" />
          <span className="hidden max-w-32 truncate sm:inline">
            {customer ? customer.user.name.split(' ')[0] : 'Sign in'}
          </span>
        </Link>
        <Link
          href="/inventory"
          className="inline-flex h-9 items-center rounded-lg bg-brand-strong px-4 text-sm font-bold text-white transition-colors hover:bg-red-700"
        >
          Buy a car
        </Link>
        <button
          type="button"
          onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
          className="-mr-2 rounded-lg p-2 hover:bg-white/5 md:hidden"
          aria-label="Toggle menu"
          aria-expanded={mobileMenuOpen}
        >
          {mobileMenuOpen ? <X className="h-6 w-6" /> : <Menu className="h-6 w-6" />}
        </button>
      </div>

      {mobileMenuOpen && (
        <nav aria-label="Mobile" className="space-y-1 border-t border-border bg-background px-4 py-3 md:hidden">
          {links.map((link) => (
            <Link
              key={link.name}
              href={link.href}
              onClick={() => setMobileMenuOpen(false)}
              aria-current={isLinkActive(link.href) ? 'page' : undefined}
              className="block rounded-lg px-3 py-3 text-base font-medium hover:bg-white/5 aria-[current=page]:text-brand"
            >
              {link.name}
            </Link>
          ))}
        </nav>
      )}
    </header>
  );
}
