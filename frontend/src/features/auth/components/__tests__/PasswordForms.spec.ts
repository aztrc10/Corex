import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { enableAutoUnmount, flushPromises, mount, RouterLinkStub } from '@vue/test-utils';
import { createMemoryHistory, createRouter, type LocationQueryRaw } from 'vue-router';

import ChangePasswordForm from '@/features/auth/components/ChangePasswordForm.vue';
import ForgotPasswordForm from '@/features/auth/components/ForgotPasswordForm.vue';
import ResetPasswordForm from '@/features/auth/components/ResetPasswordForm.vue';
import * as authService from '@/features/auth/services/authService';
import { useAuthStore } from '@/features/auth/stores/authStore';
import { authTokenStorage } from '@/shared/services/storage';

vi.mock('@/features/auth/services/authService');
enableAutoUnmount(afterEach);

beforeEach(() => {
  setActivePinia(createPinia());
  vi.resetAllMocks();
  localStorage.clear();
});

afterEach(() => localStorage.clear());

function messageResponse(message: string) {
  return { data: { message, data: null, meta: {} } } as Awaited<
    ReturnType<typeof authService.resetPassword>
  >;
}

async function mountReset(query: LocationQueryRaw) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/auth/reset-password', name: 'reset-password', component: ResetPasswordForm },
      { path: '/auth/login', name: 'login', component: { template: '<div />' } },
      { path: '/auth/forgot-password', name: 'forgot-password', component: ForgotPasswordForm },
    ],
  });
  await router.push({ name: 'reset-password', query });
  await router.isReady();
  return mount(ResetPasswordForm, { global: { plugins: [router] } });
}

describe('ResetPasswordForm', () => {
  it.each([
    ['missing parameters', {}],
    ['missing email', { token: 'reset-token' }],
    ['missing token', { email: 'learner@example.test' }],
    ['repeated token', { token: ['first', 'second'], email: 'learner@example.test' }],
    ['repeated email', { token: 'reset-token', email: ['a@example.test', 'b@example.test'] }],
  ] satisfies [string, LocationQueryRaw][])(
    'offers a new link without submitting for %s',
    async (_name, query) => {
      const wrapper = await mountReset(query);

      expect(wrapper.find('form').exists()).toBe(false);
      expect(wrapper.get('[role="alert"]').text()).toBe('El enlace no es válido o ya expiró.');
      expect(wrapper.get('a').attributes('href')).toBe('/auth/forgot-password');
      expect(authService.resetPassword).not.toHaveBeenCalled();
    },
  );

  it('submits the emailed credentials and offers login without opening a session', async () => {
    const message = 'Tu contraseña se restableció. Ya puedes iniciar sesión.';
    vi.mocked(authService.resetPassword).mockResolvedValue(messageResponse(message));
    const wrapper = await mountReset({ token: 'reset-token', email: 'learner@example.test' });

    await wrapper.get('input[name="password"]').setValue('new-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('new-password');
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(authService.resetPassword).toHaveBeenCalledExactlyOnceWith({
      token: 'reset-token',
      email: 'learner@example.test',
      password: 'new-password',
      password_confirmation: 'new-password',
    });
    expect(wrapper.get('[role="alert"]').text()).toBe(message);
    expect(wrapper.find('form').exists()).toBe(false);
    expect(wrapper.get('a').attributes('href')).toBe('/auth/login');
    expect(useAuthStore().isAuthenticated).toBe(false);
    expect(authTokenStorage.get()).toBeNull();
  });

  it('shows the token error instead of the generic validation detail and permits a retry', async () => {
    vi.mocked(authService.resetPassword).mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          detail: 'Revisa los datos enviados.',
          errors: { token: ['El enlace no es válido o ya expiró.'] },
        },
      },
    });
    const wrapper = await mountReset({ token: 'reset-token', email: 'learner@example.test' });
    await wrapper.get('input[name="password"]').setValue('new-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('new-password');

    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(wrapper.get('[role="alert"]').text()).toBe('El enlace no es válido o ya expiró.');
    expect(wrapper.get<HTMLButtonElement>('button[type="submit"]').element.disabled).toBe(false);

    vi.mocked(authService.resetPassword).mockResolvedValueOnce(
      messageResponse('Contraseña guardada.'),
    );
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(wrapper.get('[role="alert"]').text()).toBe('Contraseña guardada.');
  });
});

describe('ChangePasswordForm', () => {
  it('clears the password inputs after success and preserves the current session', async () => {
    const message = 'Tu contraseña se actualizó. Cerramos tus otras sesiones.';
    vi.mocked(authService.updatePassword).mockResolvedValue(messageResponse(message));
    const store = useAuthStore();
    store.setSession('current-session', {
      id: 1,
      name: 'Learner',
      username: 'learner',
      email: 'learner@example.test',
      role: 'user',
      has_completed_onboarding: true,
      last_login_at: null,
      created_at: '2026-09-01T10:00:00Z',
    });
    const wrapper = mount(ChangePasswordForm);
    await wrapper.get('input[name="current_password"]').setValue('old-password');
    await wrapper.get('input[name="password"]').setValue('new-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('new-password');

    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(authService.updatePassword).toHaveBeenCalledExactlyOnceWith({
      current_password: 'old-password',
      password: 'new-password',
      password_confirmation: 'new-password',
    });
    expect(wrapper.findAll('input').map((input) => input.element.value)).toEqual(['', '', '']);
    expect(wrapper.get('[role="alert"]').text()).toBe(message);
    expect(store.isAuthenticated).toBe(true);
    expect(authTokenStorage.get()).toBe('current-session');
  });

  it('renders field errors and keeps the inputs available after a rejected current password', async () => {
    vi.mocked(authService.updatePassword).mockRejectedValue({
      response: {
        status: 422,
        data: {
          detail: 'Revisa los datos enviados.',
          errors: { current_password: ['La contraseña actual no es correcta.'] },
        },
      },
    });
    const wrapper = mount(ChangePasswordForm);
    await wrapper.get('input[name="current_password"]').setValue('wrong-password');
    await wrapper.get('input[name="password"]').setValue('new-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('new-password');

    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(wrapper.text()).toContain('La contraseña actual no es correcta.');
    expect(wrapper.get('[role="alert"]').text()).toBe('Revisa los datos enviados.');
    expect(wrapper.get<HTMLInputElement>('input[name="password"]').element.value).toBe(
      'new-password',
    );
    expect(wrapper.get<HTMLButtonElement>('button[type="submit"]').element.disabled).toBe(false);
  });
});

describe('ForgotPasswordForm', () => {
  it('shows the neutral API notice without opening a session', async () => {
    const message = 'Si existe una cuenta con ese correo, te enviamos un enlace.';
    vi.mocked(authService.forgotPassword).mockResolvedValue(messageResponse(message));
    const wrapper = mount(ForgotPasswordForm, {
      global: { stubs: { RouterLink: RouterLinkStub } },
    });
    await wrapper.get('input[name="email"]').setValue('learner@example.test');

    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(authService.forgotPassword).toHaveBeenCalledExactlyOnceWith('learner@example.test');
    expect(wrapper.get('[role="alert"]').text()).toContain(message);
    expect(wrapper.find('form').exists()).toBe(false);
    expect(authTokenStorage.get()).toBeNull();
  });

  it('disables controls while sending and restores them after a rate limit response', async () => {
    let rejectRequest: (error: unknown) => void = () => {};
    vi.mocked(authService.forgotPassword).mockReturnValueOnce(
      new Promise((_resolve, reject) => {
        rejectRequest = reject;
      }),
    );
    const wrapper = mount(ForgotPasswordForm, {
      global: { stubs: { RouterLink: RouterLinkStub } },
    });
    await wrapper.get('input[name="email"]').setValue('learner@example.test');
    await wrapper.get('form').trigger('submit');

    expect(wrapper.get<HTMLButtonElement>('button[type="submit"]').element.disabled).toBe(true);
    expect(wrapper.get<HTMLInputElement>('input[name="email"]').element.disabled).toBe(true);

    rejectRequest({ response: { status: 429, data: { detail: 'Intenta de nuevo más tarde.' } } });
    await flushPromises();

    expect(wrapper.get('[role="alert"]').text()).toBe('Intenta de nuevo más tarde.');
    expect(wrapper.get<HTMLButtonElement>('button[type="submit"]').element.disabled).toBe(false);
    expect(wrapper.get<HTMLInputElement>('input[name="email"]').element.disabled).toBe(false);
  });
});
