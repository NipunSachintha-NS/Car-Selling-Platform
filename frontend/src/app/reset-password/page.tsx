import type { Metadata } from 'next';
import Link from 'next/link';
import AuthCard, { authLink } from '@/components/auth/AuthCard';
import ResetPasswordForm from './ResetPasswordForm';

// The address holds a secret token: never pass it on to other sites.
export const metadata: Metadata = { title: 'Set a new password - AutoMart', referrer: 'no-referrer' };

/** Opened from the link in the password reset email. */
export default async function ResetPasswordPage({
  searchParams,
}: {
  searchParams: Promise<{ token?: string | string[]; email?: string | string[] }>;
}) {
  const { token, email } = await searchParams;

  if (typeof token !== 'string' || typeof email !== 'string') {
    return (
      <AuthCard title="This link is not complete" text="Open the link from your email again, or ask for a new one.">
        <Link href="/forgot-password" className={authLink}>
          Get a new link
        </Link>
      </AuthCard>
    );
  }

  return <ResetPasswordForm token={token} email={email} />;
}
