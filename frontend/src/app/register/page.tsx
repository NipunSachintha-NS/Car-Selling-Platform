import type { Metadata } from 'next';
import { readReturnTo, type NextParam } from '@/lib/return-to';
import RegisterForm from './RegisterForm';

export const metadata: Metadata = { title: 'Create an account - AutoMart' };

export default async function RegisterPage({ searchParams }: { searchParams: NextParam }) {
  return <RegisterForm returnTo={await readReturnTo(searchParams)} />;
}
