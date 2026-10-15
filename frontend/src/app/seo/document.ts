import { SITE_URL, type PublicPage } from '@/app/seo/pages';

const SITE_NAME = 'Corex';

const OG_IMAGE = {
  path: '/media/og-image.png',
  width: 1200,
  height: 630,
  alt: 'Corex: repaso espaciado por patrón para LeetCode y Codeforces',
};

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

// The build fails loudly if index.html stops matching, instead of shipping a page without its head.
function replaceOnce(html: string, pattern: RegExp, replace: (match: string) => string): string {
  if (!pattern.test(html)) throw new Error(`The app shell has no match for ${pattern}.`);
  return html.replace(pattern, replace);
}

const TITLE = /<title>[^<]*<\/title>/;
const APP_ROOT = /<div id="app"><\/div>/;

export function pageUrl(page: PublicPage): string {
  return `${SITE_URL}${page.path}`;
}

function headTags(page: PublicPage): string[] {
  const url = escapeHtml(pageUrl(page));
  const title = escapeHtml(page.title);
  const description = escapeHtml(page.description);
  const tags = [
    `<title>${title}</title>`,
    `<meta name="description" content="${description}">`,
    `<link rel="canonical" href="${url}">`,
    `<meta property="og:type" content="website">`,
    `<meta property="og:site_name" content="${SITE_NAME}">`,
    `<meta property="og:title" content="${title}">`,
    `<meta property="og:description" content="${description}">`,
    `<meta property="og:url" content="${url}">`,
    `<meta property="og:image" content="${SITE_URL}${OG_IMAGE.path}">`,
    `<meta property="og:image:width" content="${OG_IMAGE.width}">`,
    `<meta property="og:image:height" content="${OG_IMAGE.height}">`,
    `<meta property="og:image:alt" content="${escapeHtml(OG_IMAGE.alt)}">`,
    `<meta name="twitter:card" content="summary_large_image">`,
  ];
  // Tells Google the site's name for its results; it belongs on the home page only.
  if (page.path === '/') {
    const site = JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'WebSite',
      name: SITE_NAME,
      url: pageUrl(page),
    }).replace(/</g, '\\u003c');
    tags.push(`<script type="application/ld+json">${site}</script>`);
  }
  return tags;
}

/**
 * A public page: the app shell with the page's own head, and its rendered markup inside `#app`.
 * `data-prerendered` tells the client that the first screen is already painted. `afterApp` is
 * inserted right after `#app`, where an inline script can still act before the first paint.
 */
export function pageDocument(shell: string, page: PublicPage, body: string, afterApp = ''): string {
  const withHead = replaceOnce(shell, TITLE, () => headTags(page).join('\n    '));
  return replaceOnce(
    withHead,
    APP_ROOT,
    () => `<div id="app" data-prerendered>${body}</div>${afterApp}`,
  );
}

/** The shell every non-public route gets: an empty `#app` kept out of search results. */
export function shellDocument(shell: string): string {
  return replaceOnce(shell, TITLE, (title) => `${title}\n    <meta name="robots" content="noindex">`);
}

export function sitemapXml(pages: readonly PublicPage[]): string {
  const urls = pages.map((page) => `  <url><loc>${escapeHtml(pageUrl(page))}</loc></url>`);
  return [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
    ...urls,
    '</urlset>',
    '',
  ].join('\n');
}
