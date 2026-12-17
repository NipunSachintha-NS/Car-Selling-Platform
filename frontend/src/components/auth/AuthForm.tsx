'use client';

import { useState, type FormEvent, type ReactNode } from 'react';
import { Eye, EyeOff } from 'lucide-react';
import { AuthError } from '@/lib/customer';

export interface AuthField {
  name: string;
  label: string;
  type: 'text' | 'email' | 'password';
  autoComplete: string;
  hint?: string;
  minLength?: number;
  maxLength?: number;
  /** Shown beside the label. */
  aside?: ReactNode;
}

interface Props {
  fields: AuthField[];
  submitLabel: string;
  onSubmit: (values: Record<string, string>) => Promise<void>;
}

/** Fields, errors and the submit button. onSubmit reports problems by throwing an AuthError. */
export default function AuthForm({ fields, submitLabel, onSubmit }: Props) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [showPassword, setShowPassword] = useState(false);

  const submit = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const values = Object.fromEntries(new FormData(e.currentTarget)) as Record<string, string>;
    setBusy(true);
    setError('');
    setFieldErrors({});
    try {
      await onSubmit(values);
    } catch (e) {
      if (!(e instanceof AuthError)) throw e;
      setError(e.message);
      setFieldErrors(e.fieldErrors);
    } finally {
      setBusy(false);
    }
  };

  return (
    <form onSubmit={submit} className="space-y-4">
      {error && (
        <p role="alert" className="rounded-xl border border-brand/40 bg-brand/10 px-4 py-3 text-sm">
          {error}
        </p>
      )}
      {fields.map(({ name, label, type, hint, aside, ...input }) => {
        const problem = fieldErrors[name];
        const note = problem ?? hint;
        return (
          <div key={name}>
            <div className="flex items-baseline justify-between gap-4 text-sm">
              <label htmlFor={name} className="font-semibold">
                {label}
              </label>
              {aside}
            </div>
            <div className="relative mt-1.5">
              <input
                id={name}
                name={name}
                type={type === 'password' && showPassword ? 'text' : type}
                required
                aria-invalid={Boolean(problem)}
                aria-describedby={note ? `${name}-note` : undefined}
                className={`h-12 w-full rounded-lg border border-input bg-background px-3.5 outline-none focus:border-brand aria-invalid:border-brand ${type === 'password' ? 'pr-12' : ''}`}
                {...input}
              />
              {type === 'password' && (
                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  aria-label={showPassword ? 'Hide password' : 'Show password'}
                  className="absolute inset-y-0 right-0 grid w-12 place-items-center text-muted-foreground hover:text-foreground"
                >
                  {showPassword ? <EyeOff className="h-5 w-5" /> : <Eye className="h-5 w-5" />}
                </button>
              )}
            </div>
            {note && (
              <p id={`${name}-note`} role={problem ? 'alert' : undefined} className={`mt-1.5 text-sm ${problem ? 'text-brand' : 'text-muted-foreground'}`}>
                {note}
              </p>
            )}
          </div>
        );
      })}
      <button
        type="submit"
        disabled={busy}
        className="h-12 w-full rounded-xl bg-brand-strong font-bold text-white transition-colors hover:bg-red-700 disabled:opacity-60"
      >
        {busy ? 'Please wait…' : submitLabel}
      </button>
    </form>
  );
}
