'use client';

import { useRef, useState } from 'react';
import Script from 'next/script';
import { startSession } from '@/lib/customer';

interface GoogleIdentity {
  initialize(config: { client_id: string; callback: (response: { credential: string }) => void }): void;
  renderButton(parent: HTMLElement, options: Record<string, string>): void;
}

declare global {
  interface Window {
    google?: { accounts: { id: GoogleIdentity } };
  }
}

const CLIENT_ID = process.env.NEXT_PUBLIC_GOOGLE_CLIENT_ID;

/** Google's own button. Pages react to the new session through useCustomer(). */
export default function GoogleSignIn() {
  const buttonRef = useRef<HTMLDivElement>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  // Not set up: email and password still work, so leave Google out.
  if (!CLIENT_ID) return null;

  const showButton = () => {
    if (!buttonRef.current || !window.google) return;
    window.google.accounts.id.initialize({
      client_id: CLIENT_ID,
      callback: async ({ credential }) => {
        setBusy(true);
        setError('');
        try {
          await startSession('google', { credential });
        } catch (e) {
          setError((e as Error).message);
        }
        setBusy(false);
      },
    });
    window.google.accounts.id.renderButton(buttonRef.current, {
      theme: 'outline',
      // Not 'large': Google then replaces the label with the visitor's name and email.
      size: 'medium',
      text: 'continue_with',
      width: String(Math.min(buttonRef.current.clientWidth, 400)), // 400 is Google's limit
    });
  };

  return (
    <div>
      <div className="my-6 flex items-center gap-4 text-sm text-muted-foreground before:h-px before:flex-1 before:bg-border after:h-px after:flex-1 after:bg-border">
        or
      </div>
      <Script
        src="https://accounts.google.com/gsi/client"
        onReady={showButton}
        onError={() => setError('Google sign-in could not load. Check your connection or ad blocker, then reload the page.')}
      />
      {/* Fixed height: the button arrives late and must not push the page down. */}
      <div ref={buttonRef} className="flex h-8 justify-center" style={{ colorScheme: 'light' }} />
      {busy && (
        <p role="status" className="mt-3 text-sm text-muted-foreground">
          Signing you in…
        </p>
      )}
      {error && (
        <p role="alert" className="mt-4 rounded-xl border border-brand/40 bg-brand/10 px-4 py-3 text-sm">
          {error}
        </p>
      )}
    </div>
  );
}
