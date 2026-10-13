import { describe, expect, it } from 'vitest';

import { pageDocument, shellDocument, sitemapXml } from '@/app/seo/document';
import { publicPages, type PublicPage } from '@/app/seo/pages';

const shell = `<!DOCTYPE html>
<html lang="es">
  <head>
    <title>Corex</title>
  </head>
  <body>
    <div id="app"></div>
  </body>
</html>`;

const [landing, privacy] = publicPages as [PublicPage, PublicPage, PublicPage];

describe('pageDocument', () => {
  it('gives each page its own canonical, description and preview tags', () => {
    const html = pageDocument(shell, privacy, '<main>Aviso</main>');

    expect(html).toContain('<title>Aviso de privacidad — Corex</title>');
    expect(html).toContain('<link rel="canonical" href="https://corex.codes/privacidad">');
    expect(html).toContain('<meta property="og:url" content="https://corex.codes/privacidad">');
    expect(html).toContain(`<meta name="description" content="${privacy.description}">`);
    expect(html).toContain('<meta property="og:image" content="https://corex.codes/media/og-image.png">');
    expect(html).toContain('<meta name="twitter:card" content="summary_large_image">');
    expect(html).not.toContain('noindex');
  });

  it('puts the rendered markup inside a marked #app, followed by the extra markup', () => {
    const html = pageDocument(shell, landing, '<h1>Corex</h1>', '<script>boot()</script>');

    expect(html).toContain('<div id="app" data-prerendered><h1>Corex</h1></div><script>boot()</script>');
  });

  it('declares the site name on the home page only', () => {
    expect(pageDocument(shell, landing, '')).toContain(
      '<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebSite","name":"Corex","url":"https://corex.codes/"}</script>',
    );
    expect(pageDocument(shell, privacy, '')).not.toContain('application/ld+json');
  });

  it('escapes text that would break out of an attribute or the head', () => {
    const page = { path: '/x', title: 'A & "B" <c>', description: '1 < 2 & "3"' };
    const html = pageDocument(shell, page, '');

    expect(html).toContain('<title>A &amp; &quot;B&quot; &lt;c&gt;</title>');
    expect(html).toContain('content="1 &lt; 2 &amp; &quot;3&quot;"');
  });

  it('fails instead of shipping a page when the shell changes shape', () => {
    expect(() => pageDocument('<html><body></body></html>', landing, '')).toThrow(
      'The app shell has no match',
    );
  });
});

describe('shellDocument', () => {
  it('keeps the shell empty and out of search results', () => {
    const html = shellDocument(shell);

    expect(html).toContain('<title>Corex</title>\n    <meta name="robots" content="noindex">');
    expect(html).toContain('<div id="app"></div>');
  });
});

describe('sitemapXml', () => {
  it('lists exactly the public pages', () => {
    const locations = [...sitemapXml(publicPages).matchAll(/<loc>(.+?)<\/loc>/g)].map((m) => m[1]);

    expect(locations).toEqual([
      'https://corex.codes/',
      'https://corex.codes/privacidad',
      'https://corex.codes/terminos',
    ]);
  });
});
