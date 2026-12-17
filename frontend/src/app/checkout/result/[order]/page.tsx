import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { fetchOrder } from '@/lib/orders';
import PaymentResult from './PaymentResult';

export const metadata: Metadata = { title: 'Payment result - AutoMart' };

export default async function ResultPage({
  params,
  searchParams,
}: {
  params: Promise<{ order: string }>;
  searchParams: Promise<{ cancelled?: string }>;
}) {
  const order = await fetchOrder((await params).order);
  if (!order) notFound();

  return <PaymentResult initialOrder={order} cancelled={Boolean((await searchParams).cancelled)} />;
}
