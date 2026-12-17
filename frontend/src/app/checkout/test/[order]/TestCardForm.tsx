'use client';

import { useState, type FormEvent, type InputHTMLAttributes } from 'react';
import { useRouter } from 'next/navigation';
import { FlaskConical, Lock } from 'lucide-react';
import CardMarks from '@/components/CardMarks';
import CheckoutSteps from '@/components/CheckoutSteps';
import Logo from '@/components/Logo';
import { apiFetch } from '@/lib/api';
import { formatRupees } from '@/lib/catalog';
import type { OrderStatus } from '@/lib/orders';

/** Always declined, so the failed path can be tried too. */
const DECLINED_CARD = '4000000000000002';

function luhn(digits: string) {
  const sum = [...digits].reverse().reduce((total, char, i) => {
    const d = Number(char) * (i % 2 ? 2 : 1);
    return total + (d > 9 ? d - 9 : d);
  }, 0);
  return digits.length >= 13 && sum % 10 === 0;
}

function expiryOk(value: string) {
  const [, month, year] = value.match(/^(\d{2}) \/ (\d{2})$/) ?? [];
  if (!month || Number(month) < 1 || Number(month) > 12) return false;
  // Cards are valid to the end of the month: the first day of the next month must be ahead.
  return new Date(2000 + Number(year), Number(month), 1) > new Date();
}

const inputClass =
  'mt-1.5 h-12 w-full rounded-lg border border-input bg-background px-3.5 tabular-nums outline-none placeholder:text-muted-foreground focus:border-brand aria-invalid:border-brand';

export default function TestCardForm({ order }: { order: OrderStatus }) {
  const router = useRouter();
  const [number, setNumber] = useState('');
  const [expiry, setExpiry] = useState('');
  const [cvc, setCvc] = useState('');
  const [touched, setTouched] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  const digits = number.replace(/\D/g, '');
  const errors = {
    number: luhn(digits) ? '' : 'Enter a valid card number.',
    expiry: expiryOk(expiry) ? '' : 'Enter a future date as MM / YY.',
    cvc: /^\d{3,4}$/.test(cvc) ? '' : 'Enter the 3 or 4 digit code.',
  };

  // Only the outcome is sent. The card details never leave this page.
  const finish = async (outcome: 'success' | 'failed' | 'cancel') => {
    setBusy(true);
    setError('');
    try {
      const res = await apiFetch('/api/payhere/test/complete', {
        method: 'POST',
        body: JSON.stringify({ order_id: order.order_id, outcome }),
      });
      // 404: already finished, for example in another tab. The result page shows how.
      if (!res.ok && res.status !== 404) throw new Error(`HTTP ${res.status}`);
      router.replace(`/checkout/result/${order.order_id}`);
    } catch {
      setError('The test payment could not be completed. Check that the backend is running.');
      setBusy(false);
    }
  };

  const pay = (e: FormEvent) => {
    e.preventDefault();
    setTouched(true);
    if (Object.values(errors).some(Boolean)) return;
    void finish(digits === DECLINED_CARD ? 'failed' : 'success');
  };

  const field = (id: keyof typeof errors, label: string, input: InputHTMLAttributes<HTMLInputElement>) => (
    <div>
      <label htmlFor={id} className="text-sm font-semibold">
        {label}
      </label>
      <input
        id={id}
        inputMode="numeric"
        autoComplete="off"
        aria-invalid={touched && Boolean(errors[id])}
        aria-describedby={touched && errors[id] ? `${id}-error` : undefined}
        className={inputClass}
        {...input}
      />
      {touched && errors[id] && (
        <p id={`${id}-error`} className="mt-1 text-sm text-brand">
          {errors[id]}
        </p>
      )}
    </div>
  );

  return (
    <main className="mx-auto max-w-xl px-4 py-8 sm:px-6 lg:py-12">
      <div className="mb-8 flex flex-wrap items-center justify-between gap-4">
        <Logo />
        <CheckoutSteps current={1} />
      </div>
      <h1 className="text-3xl font-bold tracking-tight">Card payment</h1>

      <p className="mt-5 flex items-start gap-2 rounded-xl bg-amber-500/15 px-4 py-3 text-sm text-amber-300">
        <FlaskConical className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
        Test payment. PayHere is not connected and no money is taken. Do not enter a real card.
      </p>

      <form onSubmit={pay} noValidate className="mt-5 rounded-2xl border border-border bg-card p-5 sm:p-8">
        <div className="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-5">
          <div>
            <p className="font-bold">{order.vehicle_title}</p>
            <p className="mt-1 text-xl font-bold">{formatRupees(order.amount)}</p>
          </div>
          <CardMarks />
        </div>

        {error && (
          <p role="alert" className="mt-5 rounded-xl border border-brand/40 bg-brand/10 px-4 py-3 text-sm">
            {error}
          </p>
        )}

        <div className="mt-5 space-y-4">
          {field('number', 'Card number', {
            value: number,
            placeholder: '4111 1111 1111 1111',
            onChange: (e) =>
              setNumber(
                e.target.value
                  .replace(/\D/g, '')
                  .slice(0, 19)
                  .replace(/(\d{4})(?=\d)/g, '$1 '),
              ),
          })}
          <div className="grid gap-4 sm:grid-cols-2">
            {field('expiry', 'Expiry date', {
              value: expiry,
              placeholder: 'MM / YY',
              onChange: (e) => {
                const d = e.target.value.replace(/\D/g, '').slice(0, 4);
                setExpiry(d.length > 2 ? `${d.slice(0, 2)} / ${d.slice(2)}` : d);
              },
            })}
            {field('cvc', 'Security code', {
              value: cvc,
              placeholder: '123',
              onChange: (e) => setCvc(e.target.value.replace(/\D/g, '').slice(0, 4)),
            })}
          </div>
        </div>

        <button
          type="submit"
          disabled={busy}
          className="mt-7 flex h-13 w-full items-center justify-center gap-2 rounded-xl bg-brand-strong font-bold text-white transition-colors hover:bg-red-700 disabled:opacity-60"
        >
          <Lock className="h-4 w-4" aria-hidden="true" /> {busy ? 'Please wait…' : `Pay ${formatRupees(order.amount)}`}
        </button>
        <button
          type="button"
          disabled={busy}
          onClick={() => void finish('cancel')}
          className="mt-2 h-11 w-full rounded-xl text-sm font-semibold text-muted-foreground hover:text-foreground"
        >
          Cancel payment
        </button>
      </form>

      <p className="mt-5 text-sm leading-relaxed text-muted-foreground">
        4111 1111 1111 1111 is approved and 4000 0000 0000 0002 is declined. Use any future expiry date and any security code.
      </p>
    </main>
  );
}
