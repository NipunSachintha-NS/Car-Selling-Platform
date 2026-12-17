'use client';

import { useEffect, type ReactNode } from 'react';
import { usePathname, useRouter } from 'next/navigation';
import { useCustomer } from '@/lib/customer';

/** Shows its content to signed-in customers only. Guests go to the login page, which sends them back here. */
export default function RequireCustomer({ children }: { children: ReactNode }) {
  const customer = useCustomer();
  const router = useRouter();
  const pathname = usePathname();
  const isGuest = customer === null;

  useEffect(() => {
    if (isGuest) router.replace(`/login?next=${encodeURIComponent(pathname)}`);
  }, [isGuest, pathname, router]);

  return customer ? children : <main className="min-h-[60vh]" aria-busy="true" />;
}
