'use client';

import Link from 'next/link';
import AuthCard, { authLink } from '@/components/auth/AuthCard';
import AuthForm from '@/components/auth/AuthForm';
import GoogleSignIn from '@/components/auth/GoogleSignIn';
import GuestOnly from '@/components/auth/GuestOnly';
import { startSession } from '@/lib/customer';
import { withReturnTo } from '@/lib/return-to';

export default function LoginForm({ returnTo }: { returnTo: string | null }) {
  return (
    <GuestOnly returnTo={returnTo}>
      <AuthCard title="Sign in" text={returnTo ? 'Sign in to buy this car. Checkout opens next.' : 'Sign in to buy a car on AutoMart.'}>
        <AuthForm
          submitLabel="Sign in"
          onSubmit={(values) => startSession('login', values)}
          fields={[
            { name: 'email', label: 'Email', type: 'email', autoComplete: 'email' },
            {
              name: 'password',
              label: 'Password',
              type: 'password',
              autoComplete: 'current-password',
              aside: (
                <Link href="/forgot-password" className="text-muted-foreground underline underline-offset-4 hover:text-foreground">
                  Forgot password?
                </Link>
              ),
            },
          ]}
        />
        <GoogleSignIn />
        <p className="mt-7 text-center text-sm text-muted-foreground">
          New to AutoMart?{' '}
          <Link href={withReturnTo('/register', returnTo)} className={authLink}>
            Create an account
          </Link>
        </p>
      </AuthCard>
    </GuestOnly>
  );
}
