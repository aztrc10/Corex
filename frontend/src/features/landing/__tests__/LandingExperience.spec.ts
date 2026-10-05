import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter, RouterView } from 'vue-router';
import appRouter from '@/app/router';
import { authGuard } from '@/app/router/guards';
import { useAuthStore } from '@/features/auth/stores/authStore';
import { apiClient } from '@/shared/services/apiClient';

// GSAP registers ScrollTrigger on import, which needs matchMedia; jsdom has none.
vi.hoisted(() => {
  window.matchMedia = ((media: string) => ({
    media,
    matches: false,
    onchange: null,
    addListener: () => {},
    removeListener: () => {},
    addEventListener: () => {},
    removeEventListener: () => {},
    dispatchEvent: () => false,
  })) as typeof window.matchMedia;
});
vi.mock('@/features/landing/composables/useLandingMotion', async () => {
  const { ref } = await import('vue');
  return {
    landingStepsKey: Symbol('landing-steps'),
    useLandingMotion: vi.fn<() => unknown>(() => ({
      ready: Promise.resolve(),
      steps: { active: ref(null), seek: () => false },
    })),
  };
});
vi.mock('@/features/landing/composables/useLandingPointer', () => ({
  useLandingPointer: vi.fn<() => void>(),
}));
enableAutoUnmount(afterEach);

beforeEach(() => {
  localStorage.clear();
  setActivePinia(createPinia());
  window.history.replaceState({}, '');
  document.title = 'Original title';
  vi.spyOn(window, 'scrollTo').mockImplementation(() => {});
  vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(null);
  vi.spyOn(apiClient, 'get');
  vi.spyOn(apiClient, 'post');
});
afterEach(() => {
  document.body.replaceChildren();
  document.querySelector('meta[name="description"]')?.remove();
  vi.restoreAllMocks();
});

async function render(path = '/') {
  const landing = appRouter.options.routes.find((route) => route.name === 'landing')!;
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      landing,
      ...[
        ['/auth/login', 'login'],
        ['/auth/register', 'register'],
        ['/app', 'dashboard'],
        ['/admin', 'admin.dashboard'],
        ['/privacidad', 'privacy'],
        ['/terminos', 'terms'],
      ].map(([path, name]) => ({
        path: path!,
        name,
        component: { template: '<div>Destination</div>' },
      })),
    ],
  });
  router.beforeEach(authGuard);
  await router.push(path);
  await router.isReady();
  const wrapper = mount(RouterView, { attachTo: document.body, global: { plugins: [router] } });
  await flushPromises();
  return { wrapper, router };
}

function setRole(role: 'user' | 'admin') {
  useAuthStore().setSession('1|token', {
    id: 1,
    name: 'Learner',
    username: 'learner',
    email: 'learner@example.test',
    role,
    has_completed_onboarding: true,
    last_login_at: null,
    created_at: '2026-09-01',
  });
}

describe('public landing', () => {
  it.each([
    ['guest', '/auth/register', 'Crear cuenta'],
    ['user', '/app', 'Ir a mi panel'],
    ['admin', '/admin', 'Ir a mi panel'],
  ] as const)(
    'offers the correct destination for %s without loading demo data',
    async (role, href, label) => {
      if (role !== 'guest') setRole(role);
      const { wrapper, router } = await render();
      expect(router.currentRoute.value.name).toBe('landing');
      expect(wrapper.get('.landing-hero-actions .landing-action').attributes('href')).toBe(href);
      expect(wrapper.get('.landing-hero-actions .landing-action').text()).toContain(label);
      expect(wrapper.findAll('[data-chapter]')).toHaveLength(3);
      expect(wrapper.findAll('[data-step]')).toHaveLength(3);
      expect(wrapper.findAll('details')).toHaveLength(7);
      expect(wrapper.findAll('[inert], .pin-spacer')).toHaveLength(0);
      expect(apiClient.get).not.toHaveBeenCalled();
      expect(apiClient.post).not.toHaveBeenCalled();
    },
  );

  it('navigates to an anchor once, transfers focus and supports repeating the same anchor', async () => {
    const { wrapper, router } = await render();
    vi.mocked(window.scrollTo).mockClear();
    await wrapper.get('.landing-hero-actions a[href="#como-funciona"]').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.hash).toBe('#como-funciona');
    expect(window.scrollTo).toHaveBeenCalledExactlyOnceWith({ top: 0, behavior: 'instant' });
    expect(document.activeElement?.id).toBe('como-funciona');
    await wrapper.get('.landing-hero-actions a[href="#como-funciona"]').trigger('click');
    await flushPromises();
    expect(window.scrollTo).toHaveBeenCalledTimes(2);
    await wrapper.get('.landing-skip').trigger('click');
    await flushPromises();
    expect(document.activeElement?.id).toBe('empezar');
  });

  it('reaches questions from the navigation', async () => {
    const { wrapper, router } = await render();
    await wrapper.get('.landing-nav-links a[href="#preguntas"]').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.hash).toBe('#preguntas');
    expect(document.activeElement?.id).toBe('preguntas');
  });

  it('opens the legacy FSRS deep link and can reopen it after closing', async () => {
    const { wrapper, router } = await render('/#fsrs');
    const answer = wrapper.get<HTMLDetailsElement>('#fsrs');
    expect(answer.element.open).toBe(true);
    expect(document.activeElement?.id).toBe('fsrs');
    expect(answer.text()).toContain('¿Cómo calcula Corex mis repasos?');
    answer.element.open = false;
    await router.replace({ hash: '#preguntas' });
    await router.replace({ hash: '#fsrs' });
    await flushPromises();
    expect(answer.element.open).toBe(true);
    expect(document.activeElement?.id).toBe('fsrs');
  });

  it('explains the workflow before the method and prioritizes the next review', async () => {
    const { wrapper } = await render();
    const sections = wrapper.findAll('main > section').map((section) => section.attributes('id'));
    expect(sections).toEqual(['inicio', 'como-funciona', 'el-metodo', 'preguntas', 'empezar']);
    expect(wrapper.get('.landing-panel').element.firstElementChild?.textContent).toContain(
      'Mañana',
    );
    expect(wrapper.get('#como-funciona').text()).toContain('Un patrón es una estrategia');
    expect(wrapper.get('#preguntas').text()).toContain('¿Me sirve si estoy empezando?');
    expect(wrapper.get('#preguntas').text()).toContain(
      '¿Qué aporta si ya resuelvo problemas avanzados?',
    );
  });

  it('opens and focuses a deep link', async () => {
    await render('/#como-funciona');
    expect(document.activeElement?.id).toBe('como-funciona');
  });

  it('handles an invalid encoded hash without throwing', async () => {
    const { router } = await render('/#%E0%A4%A');
    expect(router.currentRoute.value.name).toBe('landing');
    expect(window.scrollTo).toHaveBeenCalledWith({ top: 0, behavior: 'instant' });
  });

  it('restores metadata on exit and the saved position on return', async () => {
    const description = document.createElement('meta');
    description.name = 'description';
    description.content = 'Original description';
    document.head.append(description);
    const { router } = await render();
    expect(document.title).toContain('La guía de tu conocimiento');
    vi.spyOn(window, 'scrollY', 'get').mockReturnValue(1250);
    await router.push({ name: 'login' });
    await flushPromises();
    expect(window.history.state.landingScrollY).toBe(1250);
    expect(document.title).toBe('Original title');
    expect(description.content).toBe('Original description');
    vi.mocked(window.scrollTo).mockClear();
    await router.push({ name: 'landing' });
    await flushPromises();
    expect(window.scrollTo).toHaveBeenCalledExactlyOnceWith({ top: 1250, behavior: 'instant' });
  });
});
