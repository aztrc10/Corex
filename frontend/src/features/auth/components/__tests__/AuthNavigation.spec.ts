import { afterEach, describe, expect, it } from 'vitest';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';

import AuthBrandPanel from '@/features/auth/components/AuthBrandPanel.vue';
import AuthModeNav from '@/features/auth/components/AuthModeNav.vue';

enableAutoUnmount(afterEach);

function authRouter() {
  const blank = { template: '<div />' };
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'landing', component: blank },
      { path: '/auth/login', name: 'login', component: blank },
      { path: '/auth/register', name: 'register', component: blank },
    ],
  });
}

describe('auth navigation', () => {
  it('switches between login and register without stacking history', async () => {
    const router = authRouter();
    await router.push('/');
    await router.push('/auth/login');
    const wrapper = mount(AuthModeNav, { global: { plugins: [router] } });

    await wrapper.get('a[href="/auth/register"]').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.name).toBe('register');
    await wrapper.get('a[href="/auth/login"]').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.name).toBe('login');

    router.back();
    await flushPromises();
    expect(router.currentRoute.value.name).toBe('landing');
  });

  it('returns to the landing from the brand logo', async () => {
    const router = authRouter();
    await router.push('/auth/login');
    const wrapper = mount(AuthBrandPanel, {
      props: { mode: 'login' },
      global: { plugins: [router] },
    });
    const logo = wrapper.get('a[aria-label="Corex, volver a la página principal"]');
    expect(logo.attributes('href')).toBe('/');
  });
});
