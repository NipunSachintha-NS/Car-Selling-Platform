/** Account pages carry the page to open after signing in as ?next=. */
export type NextParam = Promise<{ next?: string | string[] }>;

/** Only our own checkout pages: a link must not be able to send people to another website after login. */
export async function readReturnTo(searchParams: NextParam) {
  const { next } = await searchParams;
  return typeof next === 'string' && /^\/checkout\/\d+$/.test(next) ? next : null;
}

export function withReturnTo(path: string, returnTo: string | null) {
  return returnTo ? `${path}?next=${encodeURIComponent(returnTo)}` : path;
}
