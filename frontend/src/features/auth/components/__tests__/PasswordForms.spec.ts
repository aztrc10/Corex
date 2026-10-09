import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter, type LocationQueryRaw } from 'vue-router';

import ChangePasswordForm from '@/features/auth/components/ChangePasswordForm.vue';
import ForgotPasswordForm from '@/features/auth/components/ForgotPasswordForm.vue';
import ResetPasswordForm from '@/features/auth/components/ResetPasswordForm.vue';
import * as authService from '@/features/auth/services/authService';
import { useAuthStore } from '@/features/auth/stores/authStore';
import { authTokenStorage } from '@/shared/services/storage';

const validToken = 'a'.repeat(64);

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
  it('starts without errors from an earlier reset or email verification', async () => {
    const store = useAuthStore();
    vi.mocked(authService.resetPassword).mockRejectedValue({
      response: { status: 503, data: { detail: 'Restablecimiento anterior fallido.' } },
    });
    await store
      .resetPassword({
        token: validToken,
        email: 'learner@example.test',
        password: 'new-password',
        password_confirmation: 'new-password',
      })
      .catch(() => {});
    vi.mocked(authService.verifyEmail).mockRejectedValue({
      response: { status: 403, data: { detail: 'Verificación anterior fallida.' } },
    });
    await store
      .verifyEmail({ id: '1', hash: 'abc', expires: '123', signature: 'def' })
      .catch(() => {});

    const wrapper = await mountReset({ token: validToken, email: 'learner@example.test' });

    expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    expect(wrapper.find('form').exists()).toBe(true);
  });

  it.each([
    ['missing parameters', {}],
    ['missing email', { token: validToken }],
    ['missing token', { email: 'learner@example.test' }],
    ['malformed token', { token: 'reset-token', email: 'learner@example.test' }],
    ['repeated token', { token: [validToken, validToken], email: 'learner@example.test' }],
    ['repeated email', { token: validToken, email: ['a@example.test', 'b@example.test'] }],
  ] satisfies [string, LocationQueryRaw][])(
    'offers a new link without submitting for %s',
    async (_name, query) => {
      const wrapper = await mountReset(query);

      expect(wrapper.find('form').exists()).toBe(false);
      expect(wrapper.get('[role="alert"] p').text()).toBe('El enlace no es válido o ya expiró.');
      expect(wrapper.get('a').attributes('href')).toBe('/auth/forgot-password');
      expect(authService.resetPassword).not.toHaveBeenCalled();
    },
  );

  it('submits the emailed credentials and offers login without opening a session', async () => {
    const message = 'Tu contraseña se restableció. Ya puedes iniciar sesión.';
    vi.mocked(authService.resetPassword).mockResolvedValue(messageResponse(message));
    const wrapper = await mountReset({ token: validToken, email: 'learner@example.test' });

    await wrapper.get('input[name="password"]').setValue('new-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('new-password');
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(authService.resetPassword).toHaveBeenCalledExactlyOnceWith({
      token: validToken,
      email: 'learner@example.test',
      password: 'new-password',
      password_confirmation: 'new-password',
    });
    expect(wrapper.get('[role="status"] p').text()).toBe(message);
    expect(wrapper.find('form').exists()).toBe(false);
    expect(wrapper.get('a').attributes('href')).toBe('/auth/login');
    expect(useAuthStore().isAuthenticated).toBe(false);
    expect(authTokenStorage.get()).toBeNull();
  });

  it('does not submit a second reset while the first request is pending', async () => {
    let finish!: (value: Awaited<ReturnType<typeof authService.resetPassword>>) => void;
    vi.mocked(authService.resetPassword).mockReturnValue(
      new Promise((resolve) => {
        finish = resolve;
      }),
    );
    const wrapper = await mountReset({ token: validToken, email: 'learner@example.test' });
    await wrapper.get('input[name="password"]').setValue('new-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('new-password');

    await wrapper.get('form').trigger('submit');
    await wrapper.get('form').trigger('submit');

    expect(authService.resetPassword).toHaveBeenCalledTimes(1);
    expect(wrapper.get<HTMLButtonElement>('button[type="submit"]').element.disabled).toBe(true);
    finish(messageResponse('Tu contraseña se restableció.'));
    await flushPromises();
    expect(wrapper.get('[role="status"]').text()).toContain('Contraseña actualizada');
  });

  it('shows the token error and offers a new link instead of retrying a consumed token', async () => {
    vi.mocked(authService.resetPassword).mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          detail: 'Revisa los datos enviados.',
          errors: { token: ['El enlace no es válido o ya expiró.'] },
        },
      },
    });
    const wrapper = await mountReset({ token: validToken, email: 'learner@example.test' });
    await wrapper.get('input[name="password"]').setValue('new-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('new-password');

    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(wrapper.get('[role="alert"] p').text()).toBe('El enlace no es válido o ya expiró.');
    expect(wrapper.find('form').exists()).toBe(false);
    expect(wrapper.get('a').attributes('href')).toBe('/auth/forgot-password');
    expect(authService.resetPassword).toHaveBeenCalledTimes(1);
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
      practice: null,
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

async function mountForgot() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/auth/login', name: 'login', component: { template: '<div />' } },
      { path: '/auth/forgot-password', name: 'forgot-password', component: ForgotPasswordForm },
      {
        path: '/auth/forgot-password/sent',
        name: 'forgot-password-sent',
        component: { template: '<div />' },
      },
    ],
  });
  await router.push({ name: 'forgot-password' });
  await router.isReady();
  return { wrapper: mount(ForgotPasswordForm, { global: { plugins: [router] } }), router };
}

describe('ForgotPasswordForm', () => {
  it('hands the neutral API notice to the sent screen without opening a session', async () => {
    const message = 'Si existe una cuenta con ese correo, te enviamos un enlace.';
    vi.mocked(authService.forgotPassword).mockResolvedValue(messageResponse(message));
    const { wrapper, router } = await mountForgot();
    await wrapper.get('input[name="email"]').setValue('learner@example.test');

    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(authService.forgotPassword).toHaveBeenCalledExactlyOnceWith('learner@example.test');
    expect(router.currentRoute.value.name).toBe('forgot-password-sent');
    expect(router.options.history.state).toMatchObject({ email: 'learner@example.test', message });
    expect(authTokenStorage.get()).toBeNull();
  });

  it('disables controls while sending and restores them after a rate limit response', async () => {
    let rejectRequest: (error: unknown) => void = () => {};
    vi.mocked(authService.forgotPassword).mockReturnValueOnce(
      new Promise((_resolve, reject) => {
        rejectRequest = reject;
      }),
    );
    const { wrapper } = await mountForgot();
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
