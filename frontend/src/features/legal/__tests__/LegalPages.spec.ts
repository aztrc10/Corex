import { afterEach, describe, expect, it } from 'vitest';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import PrivacyPage from '@/features/legal/pages/PrivacyPage.vue';
import TermsPage from '@/features/legal/pages/TermsPage.vue';

enableAutoUnmount(afterEach);

async function render(page: typeof PrivacyPage) {
  const blank = { template: '<div />' };
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'landing', component: blank },
      { path: '/privacidad', name: 'privacy', component: blank },
      { path: '/terminos', name: 'terms', component: blank },
    ],
  });
  await router.push('/');
  const wrapper = mount(page, { global: { plugins: [router] } });
  await flushPromises();
  return wrapper;
}

describe('legal pages', () => {
  it('states that emails are only about the account and never ask for a password', async () => {
    const text = (await render(PrivacyPage)).text();
    expect(text).toContain('No enviamos boletines ni publicidad');
    expect(text).toContain('Nunca te pediremos tu contraseña por correo');
    expect(text).toContain('No vendemos tus datos');
  });

  it('shows one heading per document and a readable update date', async () => {
    const wrapper = await render(TermsPage);
    expect(wrapper.findAll('h1').map((heading) => heading.text())).toEqual(['Términos de uso']);
    expect(wrapper.get('time').attributes('datetime')).toBe('2026-09-28');
    expect(wrapper.get('time').text()).toBe('28 de septiembre de 2026');
  });

  it('reserves Corex intellectual property without claiming FSRS', async () => {
    const wrapper = await render(TermsPage);
    const section = wrapper.findAll('section').find((s) => s.text().startsWith('Propiedad intelectual'));
    expect(section?.text()).toContain('sin permiso previo por escrito');
    expect(section?.text()).toContain('FSRS es de código abierto');
  });

  it('links back to the landing and across both documents', async () => {
    const wrapper = await render(PrivacyPage);
    const hrefs = wrapper.findAll('a').map((link) => link.attributes('href'));
    expect(hrefs).toEqual(expect.arrayContaining(['/', '/privacidad', '/terminos']));
    expect(document.title).toBe('Aviso de privacidad — Corex');
  });
});
