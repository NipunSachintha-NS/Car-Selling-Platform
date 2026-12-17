'use client';

import { useEffect, type ReactNode } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import AuthCard from '@/components/auth/AuthCard';
import { signOut, useCustomer } from '@/lib/customer';

/** Wraps the sign-in pages. Once signed in, it opens the waiting checkout or shows the account. */
export default function GuestOnly({ returnTo, children }: { returnTo: string | null; children: ReactNode }) {
  const customer = useCustomer();
  const router = useRouter();
  const isSignedIn = Boolean(customer);

  useEffect(() => {
    if (isSignedIn && returnTo) router.replace(returnTo);
  }, [isSignedIn, returnTo, router]);

  if (customer === null) return children;
  if (!customer || returnTo) return <main className="min-h-dvh" aria-busy="true" />;

  return (
    <AuthCard
      title="You are signed in"
      text={
        <span className="break-words">
          {customer.user.name}
          <br />
          {customer.user.email}
        </span>
      }
    >
      <Link href="/inventory" className="flex h-12 items-center justify-center rounded-xl bg-brand-strong font-bold text-white hover:bg-red-700">
        Choose a car
      </Link>
      <button type="button" onClick={signOut} className="mt-2 h-11 w-full text-sm font-semibold text-muted-foreground hover:text-foreground">
        Sign out
      </button>
    </AuthCard>
  );
}
