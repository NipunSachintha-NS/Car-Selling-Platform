import type { Metadata } from 'next';
import { notFound, redirect } from 'next/navigation';
import { fetchOrder } from '@/lib/orders';
import TestCardForm from './TestCardForm';

export const metadata: Metadata = { title: 'Test card payment - AutoMart' };

/** Stands in for PayHere's card page when the backend runs with PAYHERE_FAKE=true. */
export default async function TestPaymentPage({ params }: { params: Promise<{ order: string }> }) {
  const order = await fetchOrder((await params).order);
  if (!order?.test_mode) notFound();
  if (order.status !== 'pending') redirect(`/checkout/result/${order.order_id}`);

  return <TestCardForm order={order} />;
}
