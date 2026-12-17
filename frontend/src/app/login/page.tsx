import type { Metadata } from 'next';
import { readReturnTo, type NextParam } from '@/lib/return-to';
import LoginForm from './LoginForm';

export const metadata: Metadata = { title: 'Sign in - AutoMart' };

export default async function LoginPage({ searchParams }: { searchParams: NextParam }) {
  return <LoginForm returnTo={await readReturnTo(searchParams)} />;
}
