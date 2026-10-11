import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { enableAutoUnmount, flushPromises, mount, shallowMount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';

import AppLayout from '@/app/layouts/AppLayout.vue';
import { authGuard } from '@/app/router/guards';
import { useAuthStore } from '@/features/auth/stores/authStore';
import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore';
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
    practice: { goal: 'general', level: 'beginner', platforms: ['leetcode'], ratings: {}, known_pattern_ids: [] },
    last_login_at: null,
    created_at: '2026-01-01T00:00:00Z',
  });

  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      {
        path: '/app',
        name: 'dashboard',
        component: { template: '<div />' },
        meta: { requiresAuth: true, role: 'user' },
      },
      {
        path: '/app/patterns',
        name: 'patterns',
        component: { template: '<div />' },
        meta: { requiresAuth: true, role: 'user' },
      },
      {
        path: '/admin',
        name: 'admin.dashboard',
        component: { template: '<div />' },
        meta: { requiresAuth: true, role: 'admin' },
      },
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

async function mountRoutedLayout(role: 'user' | 'admin' = 'user') {
  const { defineComponent, onMounted } = await import('vue');
  const { useRoute } = await import('vue-router');
  const mounted = vi.fn<() => void>();
  const Page = defineComponent({
    setup() {
      const route = useRoute();
      onMounted(mounted);
      return { route };
    },
    template: '<h1>{{ route.path }}</h1><p>Contenido</p>',
  });
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      {
        path: '/app',
        component: AppLayout,
        meta: { role },
        children: [
          { path: '', component: Page },
          { path: 'patterns/:pattern', component: Page },
          { path: 'schedule', component: Page },
        ],
      },
    ],
  });
  await router.push('/app');
  await router.isReady();
  const wrapper = mount(
    { template: '<RouterView />' },
    {
      global: {
        plugins: [router],
        stubs: {
          transition: false,
          RouterLink: true,
          OnboardingTour: true,
          AppBottomNav: true,
          AccountMenu: true,
          ThemeToggle: true,
        },
      },
    },
  );
  await flushPromises();
  return { router, wrapper, mounted };
}

it('transitions fragment pages and different resources without remounting for query or hash', async () => {
  const { router, wrapper, mounted } = await mountRoutedLayout();
  expect(mounted).toHaveBeenCalledTimes(1);
  expect(wrapper.find('.page-enter-active').exists()).toBe(false);
  const header = wrapper.get('header').element;
  await router.push('/app/patterns/arrays');
  await vi.waitFor(() => expect(mounted).toHaveBeenCalledTimes(2));
  await router.push('/app/patterns/graphs');
  await vi.waitFor(() => expect(mounted).toHaveBeenCalledTimes(3));
  await router.push('/app/patterns/graphs?filter=easy#details');
  await flushPromises();
  expect(mounted).toHaveBeenCalledTimes(3);
  expect(wrapper.get('h1').text()).toBe('/app/patterns/graphs');
  expect(wrapper.get('header').element).toBe(header);
});

it('renders the final destination after rapid navigation', async () => {
  const { router, wrapper } = await mountRoutedLayout();
  await router.push('/app/patterns/arrays');
  await router.push('/app/patterns/graphs');
  await router.push('/app/schedule');
  await vi.waitFor(() => {
    expect(wrapper.findAll('h1')).toHaveLength(1);
    expect(wrapper.get('h1').text()).toBe('/app/schedule');
    expect(wrapper.find('.page-leave-active').exists()).toBe(false);
    expect(wrapper.find('.page-enter-active').exists()).toBe(false);
  });
});

it('keeps admin routes outside page transitions', async () => {
  const { router, wrapper } = await mountRoutedLayout('admin');
  await router.push('/app/schedule');
  await flushPromises();
  expect(wrapper.get('h1').text()).toBe('/app/schedule');
  expect(wrapper.find('.page-enter-active, .page-leave-active').exists()).toBe(false);
});

it('hides mobile navigation during the tour and restores it when paused or finished', async () => {
  const { wrapper } = await mountRoutedLayout();
  const onboarding = useOnboardingStore();
  const bottomNav = () => wrapper.find('app-bottom-nav-stub');

  expect(bottomNav().exists()).toBe(true);
  onboarding.active = true;
  await flushPromises();
  expect(bottomNav().exists()).toBe(false);

  onboarding.paused = true;
  await flushPromises();
  expect(bottomNav().exists()).toBe(true);

  onboarding.paused = false;
  await flushPromises();
  expect(bottomNav().exists()).toBe(false);

  onboarding.active = false;
  await flushPromises();
  expect(bottomNav().exists()).toBe(true);
});
