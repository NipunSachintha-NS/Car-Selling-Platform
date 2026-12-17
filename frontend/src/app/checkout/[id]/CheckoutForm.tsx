'use client';

import { useState, type FormEvent } from 'react';
import { useRouter } from 'next/navigation';
import { Lock } from 'lucide-react';
import { customerFetch, signOut, useCustomer, type CustomerSession } from '@/lib/customer';

const FIELDS = [
  { name: 'customer_name', label: 'Full name', type: 'text', autoComplete: 'name', maxLength: 255, wide: true },
  { name: 'email', label: 'Email', type: 'email', autoComplete: 'email', maxLength: 255 },
  { name: 'phone', label: 'Mobile number', type: 'tel', autoComplete: 'tel', maxLength: 30 },
  { name: 'address', label: 'Address', type: 'text', autoComplete: 'street-address', maxLength: 255, wide: true },
  { name: 'city', label: 'City', type: 'text', autoComplete: 'address-level2', maxLength: 100 },
];

/** PayHere's page expects a normal form post from the browser, signed fields included. */
function postToGateway(action: string, fields: Record<string, string>) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = action;
  for (const [name, value] of Object.entries(fields)) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    form.appendChild(input);
  }
  document.body.appendChild(form);
  form.submit();
}

/** Rendered inside RequireCustomer, so there is always a customer. The API checks this too. */
export default function CheckoutForm({ vehicleId }: { vehicleId: number }) {
  const customer = useCustomer();

  return customer ? <DetailsForm key={customer.token} vehicleId={vehicleId} customer={customer} /> : null;
}

function DetailsForm({ vehicleId, customer }: { vehicleId: number; customer: CustomerSession }) {
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const known: Record<string, string> = { customer_name: customer.user.name, email: customer.user.email };
  const [fieldErrors, setFieldErrors] = useState<Record<string, string[]>>({});

  const submit = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const details = Object.fromEntries(new FormData(e.currentTarget));
    setBusy(true);
    setError('');
    setFieldErrors({});

    try {
      const res = await customerFetch('/api/orders', customer, {
        method: 'POST',
        body: JSON.stringify({ ...details, vehicle_id: vehicleId }),
      });
      const json = await res.json();

      if (res.ok) {
        // Stay busy: the browser is leaving this page.
        if (json.data.test_mode) router.push(`/checkout/test/${json.data.order_id}`);
        else postToGateway(json.data.action, json.data.fields);
        return;
      }
      if (res.status === 422) setFieldErrors(json.errors ?? {});
      setError(
        res.status === 429
          ? 'Too many attempts. Please wait a minute and try again.'
          : res.status >= 500 && res.status !== 503
            ? 'Something went wrong. Please try again.'
            : json.message,
      );
    } catch {
      setError('We could not reach the payment service. Check your connection and try again.');
    }
    setBusy(false);
  };

  return (
    <form onSubmit={submit}>
      <h2 className="text-xl font-bold">Your details</h2>
      <p className="mt-1 text-sm text-muted-foreground">We use these for the payment and to arrange the handover.</p>
      <p className="mt-3 text-sm text-muted-foreground">
        Signed in as <span className="font-semibold break-all text-foreground">{customer.user.email}</span>.{' '}
        <button type="button" onClick={signOut} className="font-semibold underline underline-offset-2 hover:text-foreground">
          Use another account
        </button>
      </p>

      {error && (
        <p role="alert" className="mt-5 rounded-xl border border-brand/40 bg-brand/10 px-4 py-3 text-sm">
          {error}
        </p>
      )}

      <div className="mt-6 grid gap-4 sm:grid-cols-2">
        {FIELDS.map((f) => (
          <div key={f.name} className={f.wide ? 'sm:col-span-2' : ''}>
            <label htmlFor={f.name} className="text-sm font-semibold">
              {f.label}
            </label>
            <input
              id={f.name}
              name={f.name}
              type={f.type}
              autoComplete={f.autoComplete}
              defaultValue={known[f.name]}
              required
              maxLength={f.maxLength}
              aria-invalid={Boolean(fieldErrors[f.name])}
              aria-describedby={fieldErrors[f.name] ? `${f.name}-error` : undefined}
              className="mt-1.5 h-12 w-full rounded-lg border border-input bg-background px-3.5 outline-none focus:border-brand aria-invalid:border-brand"
            />
            {fieldErrors[f.name] && (
              <p id={`${f.name}-error`} className="mt-1 text-sm text-brand">
                {fieldErrors[f.name][0]}
              </p>
            )}
          </div>
        ))}
      </div>

      <button
        type="submit"
        disabled={busy}
        className="mt-8 flex h-13 w-full items-center justify-center gap-2 rounded-xl bg-brand-strong text-base font-bold text-white transition-colors hover:bg-red-700 disabled:opacity-60"
      >
        <Lock className="h-4 w-4" aria-hidden="true" />
        {busy ? 'Please wait…' : 'Continue to card payment'}
      </button>
      <p className="mt-3 text-center text-sm text-muted-foreground">
        You enter your card on PayHere&apos;s secure page. We never see or store it.
      </p>
    </form>
  );
}
