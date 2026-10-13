import { privacyPolicy, termsOfUse } from '@/features/legal/data/content';

export const SITE_URL = 'https://corex.codes';

export interface PublicPage {
  path: string;
  title: string;
  description: string;
}

/**
 * The pages search engines may index. Each one is prerendered at build time with its own head and
 * listed in the sitemap; every other route is served the noindex shell.
 */
export const publicPages: readonly PublicPage[] = [
  {
    path: '/',
    title: 'Corex — Repaso espaciado para LeetCode y algoritmos',
    description:
      'Corex usa repaso espaciado para que no olvides los patrones de LeetCode: resuelve un problema, registra cómo te fue y repasa justo antes de olvidarlo.',
  },
  {
    path: '/privacidad',
    title: `${privacyPolicy.title} — Corex`,
    description: privacyPolicy.summary,
  },
  {
    path: '/terminos',
    title: `${termsOfUse.title} — Corex`,
    description: termsOfUse.summary,
  },
];

/** The public page at `path`, ignoring a trailing slash. */
export function publicPageFor(path: string): PublicPage | undefined {
  const normalized = path.length > 1 ? path.replace(/\/+$/, '') : path;
  return publicPages.find((page) => page.path === normalized);
}
