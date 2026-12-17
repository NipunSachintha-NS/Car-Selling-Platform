import type { ReactNode } from 'react';
import Logo from '@/components/Logo';

export const authLink = 'font-semibold text-foreground underline underline-offset-4 hover:text-brand';

/** The frame every account page shares: only the form, in the middle of the screen. */
export default function AuthCard({ title, text, children }: { title: string; text?: ReactNode; children?: ReactNode }) {
  return (
    <main className="flex min-h-dvh items-center justify-center px-5 py-10">
      <div className="w-full max-w-md">
        <Logo />
        <h1 className="mt-10 text-3xl font-bold tracking-tight">{title}</h1>
        {text && <p className="mt-3 leading-relaxed text-muted-foreground">{text}</p>}
        {children && <div className="mt-7">{children}</div>}
      </div>
    </main>
  );
}
