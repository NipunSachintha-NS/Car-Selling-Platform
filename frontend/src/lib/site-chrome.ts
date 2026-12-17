const STANDALONE = [
  '/admin',
  '/login',
  '/register',
  '/forgot-password',
  '/reset-password',
  '/checkout/test',
  '/checkout/result',
];

/** The staff area, account pages and payment pages show without the site's menu, footer and AI assistant. */
export function isStandalonePage(pathname: string) {
  return STANDALONE.some((path) => pathname === path || pathname.startsWith(`${path}/`));
}
