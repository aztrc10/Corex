import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { createPinia } from 'pinia';
import { createMemoryHistory } from 'vue-router';

import App from './App.vue';
import { createAppRouter } from '@/app/router';
import { pageDocument, shellDocument, sitemapXml } from '@/app/seo/document';
import { publicPages, type PublicPage } from '@/app/seo/pages';
import { cinematicFirstFrameScript } from '@/features/landing/utils/cinematic';

export interface PrerenderedFile {
  /** Path inside dist/. */
  file: string;
  content: string;
}

// A guest's view of the page: no guards and no session, as a crawler sees it.
async function renderPage(page: PublicPage): Promise<string> {
  const app = createSSRApp(App);
  app.use(createPinia());
  const router = createAppRouter(createMemoryHistory());
  app.use(router);
  await router.push(page.path);
  await router.isReady();
  return renderToString(app);
}

/** Every file the build adds to dist/: the public pages, the noindex shell and the sitemap. */
export async function prerender(shell: string): Promise<PrerenderedFile[]> {
  const files: PrerenderedFile[] = [];
  for (const page of publicPages) {
    const body = await renderPage(page);
    files.push({
      file: page.path === '/' ? 'index.html' : `${page.path.slice(1)}/index.html`,
      content: pageDocument(shell, page, body, page.path === '/' ? cinematicFirstFrameScript : ''),
    });
  }
  files.push({ file: 'spa.html', content: shellDocument(shell) });
  files.push({ file: 'sitemap.xml', content: sitemapXml(publicPages) });
  return files;
}
