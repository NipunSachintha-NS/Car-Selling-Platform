import { useSyncExternalStore } from 'react';
import { apiFetch } from '@/lib/api';

/** Kept apart from the staff session (admin_token), so signing in to one never affects the other. */
const STORAGE_KEY = 'customer_session';
const CHANGED = 'customer-session-changed';

export interface CustomerSession {
  token: string;
  user: { name: string; email: string };
}

function subscribe(onChange: () => void) {
  window.addEventListener(CHANGED, onChange);
  window.addEventListener('storage', onChange); // other tabs
  return () => {
    window.removeEventListener(CHANGED, onChange);
    window.removeEventListener('storage', onChange);
  };
}

function parse(raw: string | null): CustomerSession | null {
  try {
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

function save(session: CustomerSession | null) {
  if (session) localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
  else localStorage.removeItem(STORAGE_KEY);
  window.dispatchEvent(new Event(CHANGED));
}

/** undefined until the browser has been checked, null when signed out. */
export function useCustomer(): CustomerSession | null | undefined {
  const raw = useSyncExternalStore<string | null | undefined>(
    subscribe,
    () => localStorage.getItem(STORAGE_KEY),
    () => undefined,
  );
  return raw === undefined ? undefined : parse(raw);
}

/** Its message can be shown to the customer; fieldErrors holds the first problem of each form field. */
export class AuthError extends Error {
  constructor(
    message: string,
    readonly fieldErrors: Record<string, string> = {},
  ) {
    super(message);
  }
}

/** Posts to an account endpoint and returns its JSON. Throws an AuthError for anything but success. */
export async function postAuth(path: string, body: Record<string, unknown>) {
  let res: Response;
  try {
    res = await apiFetch(`/api/auth/${path}`, { method: 'POST', body: JSON.stringify(body) });
  } catch {
    throw new AuthError('We could not reach the server. Check your connection and try again.');
  }
  const json = await res.json().catch(() => null);
  if (res.ok && json) return json;
  if (res.status === 429) throw new AuthError('Too many attempts. Please wait a minute and try again.');
  if (res.status === 422 && json?.errors) {
    const errors = Object.entries<string[]>(json.errors).map(([name, messages]) => [name, messages[0]]);
    throw new AuthError('', Object.fromEntries(errors));
  }
  throw new AuthError(res.status === 500 || !json?.message ? 'Something went wrong. Please try again.' : json.message);
}

/** Google sign-in, password sign-in and registration all answer with a new session. */
export async function startSession(path: 'google' | 'login' | 'register', body: Record<string, unknown>) {
  const { token, user } = await postAuth(path, body);
  save({ token, user });
}

export function signOut() {
  const session = parse(localStorage.getItem(STORAGE_KEY));
  save(null);
  // Also end it on the server. The browser is signed out even if this fails.
  if (session) void customerFetch('/api/logout', session, { method: 'POST' }).catch(() => {});
}

/** A request made as the signed-in customer. An expired session signs the browser out. */
export async function customerFetch(path: string, session: CustomerSession, options: RequestInit = {}) {
  const res = await apiFetch(path, { ...options, headers: { Authorization: `Bearer ${session.token}` } });
  if (res.status === 401) save(null);
  return res;
}
