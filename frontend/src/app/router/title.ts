import type { RouteLocationNormalized } from 'vue-router';

import { publicPageFor } from '@/app/seo/pages';

/** Keeps the tab title on the one the page was prerendered with; private screens read "Corex". */
export function syncDocumentTitle(to: RouteLocationNormalized): void {
  document.title = publicPageFor(to.path)?.title ?? 'Corex';
}
