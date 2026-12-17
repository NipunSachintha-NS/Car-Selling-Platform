'use client';

import { useState } from 'react';
import Link from 'next/link';
import AuthCard, { authLink } from '@/components/auth/AuthCard';
import AuthForm from '@/components/auth/AuthForm';
import { postAuth } from '@/lib/customer';

export default function ForgotPasswordForm() {
  const [sentTo, setSentTo] = useState('');

  if (sentTo) {
    return (
      <AuthCard
        title="Check your email"
        text={
          <span role="status" className="break-words">
            If {sentTo} has an account, we have sent it a link to set a new password. The link works for 60 minutes. Look in your
            spam folder too.
          </span>
        }
      >
        <p className="text-sm">
          <button type="button" onClick={() => setSentTo('')} className={authLink}>
            Try another email
          </button>
        </p>
      </AuthCard>
    );
  }

  return (
    <AuthCard title="Forgot password?" text="Enter your email and we will send you a link to set a new one.">
      <AuthForm
        submitLabel="Send link"
        fields={[{ name: 'email', label: 'Email', type: 'email', autoComplete: 'email' }]}
        onSubmit={async (values) => {
          await postAuth('forgot-password', values);
          setSentTo(values.email);
        }}
      />
      <p className="mt-7 text-center text-sm">
        <Link href="/login" className={authLink}>
          Back to sign in
        </Link>
      </p>
    </AuthCard>
  );
}
