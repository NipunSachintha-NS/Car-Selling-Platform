'use client';

import Link from 'next/link';
import AuthCard, { authLink } from '@/components/auth/AuthCard';
import AuthForm from '@/components/auth/AuthForm';
import GoogleSignIn from '@/components/auth/GoogleSignIn';
import GuestOnly from '@/components/auth/GuestOnly';
import { startSession } from '@/lib/customer';
import { withReturnTo } from '@/lib/return-to';

export default function RegisterForm({ returnTo }: { returnTo: string | null }) {
  return (
    <GuestOnly returnTo={returnTo}>
      <AuthCard title="Create an account" text={returnTo ? 'Then checkout opens for the car you chose.' : 'You need one to buy a car on AutoMart.'}>
        <AuthForm
          submitLabel="Create account"
          onSubmit={(values) => startSession('register', values)}
          fields={[
            { name: 'name', label: 'Full name', type: 'text', autoComplete: 'name', maxLength: 255 },
            { name: 'email', label: 'Email', type: 'email', autoComplete: 'email', maxLength: 255 },
            {
              name: 'password',
              label: 'Password',
              type: 'password',
              autoComplete: 'new-password',
              hint: 'At least 8 characters.',
              minLength: 8,
              maxLength: 72,
            },
          ]}
        />
        <GoogleSignIn />
        <p className="mt-7 text-center text-sm text-muted-foreground">
          Already have an account?{' '}
          <Link href={withReturnTo('/login', returnTo)} className={authLink}>
            Sign in
          </Link>
        </p>
      </AuthCard>
    </GuestOnly>
  );
}
