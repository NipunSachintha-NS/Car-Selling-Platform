'use client';

import { usePathname } from 'next/navigation';
import { isStandalonePage } from '@/lib/site-chrome';
import Navbar from '@/components/Navbar';

export default function ConditionalNavbar() {
  const pathname = usePathname();

  if (isStandalonePage(pathname)) {
    return null;
  }

  return <Navbar />;
}
