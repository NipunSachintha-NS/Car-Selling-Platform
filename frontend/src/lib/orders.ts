import { apiFetch } from '@/lib/api';

export interface OrderStatus {
  order_id: string;
  vehicle_id: number | null;
  vehicle_title: string;
  amount: string;
  currency: string;
  status: 'pending' | 'paid' | 'failed' | 'cancelled' | 'refund_due' | 'charged_back';
  test_mode: boolean;
}

/** null means the order does not exist; throws when the server cannot be reached. */
export async function fetchOrder(orderId: string): Promise<OrderStatus | null> {
  const res = await apiFetch(`/api/orders/${encodeURIComponent(orderId)}`, { cache: 'no-store' });
  if (res.status === 404) return null;
  if (!res.ok) throw new Error(`Order request failed with HTTP ${res.status}`);
  return (await res.json()).data;
}
