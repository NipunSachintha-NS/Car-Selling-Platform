'use client';

import { useState } from 'react';
import Link from 'next/link';
import AuthCard, { authLink } from '@/components/auth/AuthCard';
import AuthForm from '@/components/auth/AuthForm';
import { postAuth } from '@/lib/customer';

export default function ResetPasswordForm({ token, email }: { token: string; email: string }) {
  const [done, setDone] = useState(false);

  if (done) {
    return (
      <AuthCard title="Password changed" text={<span role="status">You can now sign in with your new password.</span>}>
        <Link href="/login" className="flex h-12 items-center justify-center rounded-xl bg-brand-strong font-bold text-white hover:bg-red-700">
          Sign in
        </Link>
      </AuthCard>
    );
  }

  return (
    <AuthCard title="Set a new password" text={<span className="break-words">For {email}</span>}>
      <AuthForm
        submitLabel="Save new password"
        fields={[
          {
            name: 'password',
            label: 'New password',
            type: 'password',
            autoComplete: 'new-password',
            hint: 'At least 8 characters.',
            minLength: 8,
            maxLength: 72,
          },
        ]}
        onSubmit={async ({ password }) => {
          await postAuth('reset-password', { token, email, password });
          setDone(true);
        }}
      />
      <p className="mt-7 text-center text-sm">
        <Link href="/forgot-password" className={authLink}>
          Get a new link
        </Link>
      </p>
    </AuthCard>
  );
}
