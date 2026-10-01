import { afterEach, beforeEach, expect, it } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { enableAutoUnmount, flushPromises, shallowMount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';

import AppLayout from '@/app/layouts/AppLayout.vue';
import { authGuard } from '@/app/router/guards';
import { useAuthStore } from '@/features/auth/stores/authStore';
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue';

enableAutoUnmount(afterEach);

beforeEach(() => {
  localStorage.clear();
  setActivePinia(createPinia());
});

it('shows a dismissible access notice after a role redirect and clears it on another page', async () => {
  const auth = useAuthStore();
  auth.setSession('1|token', {
    id: 1,
    name: 'Ada',
    username: null,
    email: 'ada@corex.app',
    role: 'user',
    has_completed_onboarding: true,
    last_login_at: null,
    created_at: '2026-01-01T00:00:00Z',
  });

  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/app', name: 'dashboard', component: { template: '<div />' }, meta: { requiresAuth: true, role: 'user' } },
      { path: '/app/patterns', name: 'patterns', component: { template: '<div />' }, meta: { requiresAuth: true, role: 'user' } },
      { path: '/admin', name: 'admin.dashboard', component: { template: '<div />' }, meta: { requiresAuth: true, role: 'admin' } },
    ],
  });
  router.beforeEach(authGuard);
  await router.push('/app');
  await router.isReady();

  const wrapper = shallowMount(AppLayout, { global: { plugins: [router] } });
  expect(wrapper.findComponent(AlertMessage).exists()).toBe(false);

  await router.push('/admin');
  await flushPromises();

  const notice = wrapper.getComponent(AlertMessage);
  expect(router.currentRoute.value.name).toBe('dashboard');
  expect(notice.props('message')).toBe('No tienes permisos para acceder a esa sección.');
  expect(notice.props('dismissible')).toBe(true);

  await notice.vm.$emit('dismiss');
  await flushPromises();
  expect(wrapper.findComponent(AlertMessage).exists()).toBe(false);

  await router.push('/admin');
  await flushPromises();
  expect(wrapper.findComponent(AlertMessage).exists()).toBe(true);

  await router.push('/app/patterns');
  await flushPromises();
  expect(auth.accessNotice).toBe('');
  expect(wrapper.findComponent(AlertMessage).exists()).toBe(false);
});
