'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { CircleAlert, CircleCheck, CircleX, LoaderCircle } from 'lucide-react';
import CheckoutSteps from '@/components/CheckoutSteps';
import Logo from '@/components/Logo';
import { formatRupees } from '@/lib/catalog';
import { fetchOrder, type OrderStatus } from '@/lib/orders';

const POLL_MS = 3000;

const RESULTS = {
  pending: {
    icon: LoaderCircle,
    tone: 'text-amber-300 animate-spin',
    title: 'Confirming your payment',
    text: 'We are waiting for PayHere to confirm it. This page updates by itself, so please do not pay again.',
  },
  paid: {
    icon: CircleCheck,
    tone: 'text-emerald-400',
    title: 'Payment received. The car is yours!',
    text: 'Our team will call you to arrange the papers and handover. Keep your order number.',
  },
  failed: {
    icon: CircleX,
    tone: 'text-brand',
    title: 'Payment failed',
    text: 'The payment did not go through. Try again, or use another card.',
  },
  cancelled: {
    icon: CircleX,
    tone: 'text-muted-foreground',
    title: 'Payment cancelled',
    text: 'You left before paying, so nothing was bought.',
  },
  refund_due: {
    icon: CircleAlert,
    tone: 'text-amber-300',
    title: 'This car was already sold',
    text: 'Your payment arrived after another buyer’s, so we owe you a full refund. Please contact us with your order number.',
  },
  charged_back: {
    icon: CircleAlert,
    tone: 'text-amber-300',
    title: 'Payment reversed',
    text: 'Your bank reversed this payment. Please contact us with your order number.',
  },
};

export default function PaymentResult({ initialOrder, cancelled }: { initialOrder: OrderStatus; cancelled: boolean }) {
  const [order, setOrder] = useState(initialOrder);
  // PayHere may send no notification for a cancelled checkout, so the order itself can still say pending.
  const status = cancelled && order.status === 'pending' ? 'cancelled' : order.status;
  const waiting = status === 'pending';

  useEffect(() => {
    if (!waiting) return;
    const timer = window.setInterval(async () => {
      try {
        const latest = await fetchOrder(order.order_id);
        if (latest) setOrder(latest);
      } catch {
        // Offline or restarting: the next tick tries again.
      }
    }, POLL_MS);
    return () => window.clearInterval(timer);
  }, [waiting, order.order_id]);

  const { icon: Icon, tone, title, text } = RESULTS[status];
  const canRetry = (status === 'failed' || status === 'cancelled') && order.vehicle_id !== null;
  const details = [
    ['Car', order.vehicle_title],
    ['Amount', formatRupees(order.amount)],
    ['Order number', order.order_id],
  ];

  return (
    <main className="mx-auto max-w-xl px-4 py-10 sm:px-6 lg:py-16">
      <div className="mb-8 flex flex-wrap items-center justify-between gap-4">
        <Logo />
        <CheckoutSteps current={2} />
      </div>
      <div className="rounded-2xl border border-border bg-card p-6 sm:p-10">
        <div role="status">
          <Icon className={`h-12 w-12 ${tone}`} aria-hidden="true" />
          <h1 className="mt-5 text-2xl font-bold leading-tight sm:text-3xl">{title}</h1>
          <p className="mt-3 leading-relaxed text-muted-foreground">{text}</p>
        </div>

        <dl className="mt-8 space-y-3 border-t border-border pt-6 text-sm">
          {details.map(([label, value]) => (
            <div key={label} className="flex justify-between gap-6">
              <dt className="shrink-0 text-muted-foreground">{label}</dt>
              <dd className="text-right font-semibold">{value}</dd>
            </div>
          ))}
        </dl>
        {order.test_mode && <p className="mt-5 text-sm text-amber-300">Test payment. No money was taken.</p>}

        <div className="mt-8 flex flex-wrap gap-3">
          {canRetry && (
            <Link
              href={`/checkout/${order.vehicle_id}`}
              className="inline-flex h-12 items-center rounded-xl bg-brand-strong px-6 font-bold text-white hover:bg-red-700"
            >
              Try again
            </Link>
          )}
          <Link href="/contact" className="inline-flex h-12 items-center rounded-xl border border-input px-6 font-semibold hover:bg-white/5">
            Contact us
          </Link>
          <Link href="/inventory" className="inline-flex h-12 items-center px-2 font-semibold text-muted-foreground hover:text-foreground">
            See more cars
          </Link>
        </div>
      </div>
    </main>
  );
}
