import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';

import CheckEmailPanel from '@/features/auth/components/CheckEmailPanel.vue';
import LoginForm from '@/features/auth/components/LoginForm.vue';
import RegisterForm from '@/features/auth/components/RegisterForm.vue';
import VerifyEmailStatus from '@/features/auth/components/VerifyEmailStatus.vue';
import * as authService from '@/features/auth/services/authService';
import { useAuthStore } from '@/features/auth/stores/authStore';

vi.mock('@/features/auth/services/authService');
enableAutoUnmount(afterEach);
afterEach(() => document.body.replaceChildren());
afterEach(() => vi.useRealTimers());

beforeEach(() => {
  localStorage.clear();
  setActivePinia(createPinia());
  vi.resetAllMocks();
});

async function mountAt(
  component: typeof LoginForm | typeof RegisterForm | typeof VerifyEmailStatus,
  path: string,
  attach = false,
) {
  const router = authRouter();
  await router.push(path);
  await router.isReady();
  const host = attach ? document.body.appendChild(document.createElement('div')) : undefined;
  return { wrapper: mount(component, { attachTo: host, global: { plugins: [router] } }), router };
}

function authRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/auth/login', name: 'login', component: LoginForm },
      { path: '/auth/register', name: 'register', component: RegisterForm },
      {
        path: '/auth/forgot-password',
        name: 'forgot-password',
        component: { template: '<div />' },
      },
      { path: '/auth/register/sent', name: 'register-sent', component: { template: '<div />' } },
      { path: '/auth/verify-email', name: 'verify-email', component: VerifyEmailStatus },
      { path: '/privacidad', name: 'privacy', component: { template: '<div />' } },
      { path: '/terminos', name: 'terms', component: { template: '<div />' } },
      {
        path: '/app',
        name: 'dashboard',
        component: { template: '<div />' },
        meta: { role: 'user' },
      },
      {
        path: '/admin',
        name: 'admin.dashboard',
        component: { template: '<div />' },
        meta: { role: 'admin' },
      },
    ],
  });
}

describe('LoginForm', () => {
  it.each(['/auth/login', '/auth/login?redirect=%2Fapp'])(
    'sends an admin to their dashboard from %s without an access warning',
    async (path) => {
      vi.mocked(authService.login).mockResolvedValue({
        data: {
          message: 'Bienvenido.',
          data: {
            id: 2,
            name: 'Admin',
            username: 'admin',
            email: 'admin@example.test',
            role: 'admin',
            has_completed_onboarding: true,
            practice: null,
            last_login_at: null,
            created_at: '2026-09-01',
          },
          meta: { token: '1|token' },
        },
      } as unknown as Awaited<ReturnType<typeof authService.login>>);
      const { wrapper, router } = await mountAt(LoginForm, path);
      useAuthStore().setAccessNotice('Aviso anterior');

      await wrapper.get('input[name="email"]').setValue('admin@example.test');
      await wrapper.get('input[name="password"]').setValue('secret');
      await wrapper.get('form').trigger('submit');
      await flushPromises();

      expect(router.currentRoute.value.name).toBe('admin.dashboard');
      expect(useAuthStore().accessNotice).toBe('');
    },
  );

  it('submits only once while pending, preserves remember, and navigates after success', async () => {
    let finish!: (value: Awaited<ReturnType<typeof authService.login>>) => void;
    vi.mocked(authService.login).mockReturnValue(
      new Promise((resolve) => {
        finish = resolve;
      }),
    );
    const { wrapper, router } = await mountAt(LoginForm, '/auth/login?redirect=%2Fapp');
    await wrapper.get('input[name="email"]').setValue('learner@example.test');
    await wrapper.get('input[name="password"]').setValue('secret');
    await wrapper.get('[role="switch"]').trigger('click');
    await wrapper.get('form').trigger('submit');
    await wrapper.get('form').trigger('submit');

    expect(authService.login).toHaveBeenCalledExactlyOnceWith({
      email: 'learner@example.test',
      password: 'secret',
      remember: true,
    });
    expect(wrapper.get<HTMLButtonElement>('button[type="submit"]').element.disabled).toBe(true);

    finish({
      data: {
        message: 'Bienvenido.',
        data: {
          id: 1,
          name: 'Learner',
          username: 'learner',
          email: 'learner@example.test',
          role: 'user',
          has_completed_onboarding: false,
          practice: null,
          last_login_at: null,
          created_at: '2026-09-01',
        },
        meta: { token: '1|token' },
      },
    } as unknown as Awaited<ReturnType<typeof authService.login>>);
    await flushPromises();
    expect(useAuthStore().isAuthenticated).toBe(true);
    expect(router.currentRoute.value.fullPath).toBe('/app');
  });

  it('offers a real resend after the API rejects an unverified account', async () => {
    vi.mocked(authService.login).mockRejectedValue({
      response: {
        status: 403,
        data: {
          type: 'https://corex.app/problems/email-not-verified',
          detail: 'Confirma tu correo.',
        },
      },
    });
    vi.mocked(authService.resendVerification).mockResolvedValue({
      data: { message: 'Si la cuenta existe, te enviamos un enlace.', data: null, meta: {} },
    } as Awaited<ReturnType<typeof authService.resendVerification>>);
    const { wrapper } = await mountAt(LoginForm, '/auth/login');
    await wrapper.get('input[name="email"]').setValue('learner@example.test');
    await wrapper.get('input[name="password"]').setValue('secret');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.text()).toContain('Confirma tu correo.');
    await wrapper.get('button[type="button"]:not([role="switch"])').trigger('click');
    await flushPromises();
    expect(authService.resendVerification).toHaveBeenCalledExactlyOnceWith('learner@example.test');
  });

  it('clears the previous account verification action when the email changes', async () => {
    vi.mocked(authService.login).mockRejectedValue({
      response: {
        status: 403,
        data: {
          type: 'https://corex.app/problems/email-not-verified',
          detail: 'Confirma tu correo.',
        },
      },
    });
    const { wrapper } = await mountAt(LoginForm, '/auth/login');
    await wrapper.get('input[name="email"]').setValue('first@example.test');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.text()).toContain('Reenviar correo de confirmación');

    await wrapper.get('input[name="email"]').setValue('second@example.test');

    expect(wrapper.text()).not.toContain('Reenviar correo de confirmación');
    expect(wrapper.text()).not.toContain('Confirma tu correo.');
    expect(authService.resendVerification).not.toHaveBeenCalled();
  });

  function rejectAsRateLimited(retryAfter: number) {
    vi.mocked(authService.login).mockRejectedValue({
      response: {
        status: 429,
        data: {
          type: 'https://corex.app/problems/rate-limit-exceeded',
          detail: 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
          retry_after: retryAfter,
        },
      },
    });
  }

  it('locks the submit button for the seconds a 429 asks and unlocks it afterwards', async () => {
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval', 'Date'] });
    rejectAsRateLimited(3);
    const { wrapper } = await mountAt(LoginForm, '/auth/login');
    await wrapper.get('input[name="email"]').setValue('learner@example.test');
    await wrapper.get('input[name="password"]').setValue('secret');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    const submit = wrapper.get<HTMLButtonElement>('button[type="submit"]');

    expect(submit.element.disabled).toBe(true);
    expect(submit.text()).toBe('Reintenta en 0:03');
    await wrapper.get('form').trigger('submit');
    expect(authService.login).toHaveBeenCalledOnce();

    vi.advanceTimersByTime(3000);
    await flushPromises();

    expect(submit.element.disabled).toBe(false);
    expect(submit.text()).toBe('Entrar');
    expect(wrapper.text()).not.toContain('Hiciste demasiadas solicitudes.');
  });

  it('keeps the remaining wait when the form is left and opened again', async () => {
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval', 'Date'] });
    rejectAsRateLimited(3);
    const first = await mountAt(LoginForm, '/auth/login');
    await first.wrapper.get('form').trigger('submit');
    await flushPromises();
    first.wrapper.unmount();
    vi.advanceTimersByTime(1000);

    const { wrapper } = await mountAt(LoginForm, '/auth/login');
    const submit = wrapper.get<HTMLButtonElement>('button[type="submit"]');

    expect(submit.element.disabled).toBe(true);
    expect(submit.text()).toBe('Reintenta en 0:02');

    vi.advanceTimersByTime(2000);
    await flushPromises();

    expect(submit.element.disabled).toBe(false);
  });
});

describe('RegisterForm', () => {
  it('requires username and submits the backend fields without starting a session', async () => {
    vi.mocked(authService.register).mockResolvedValue({
      data: { message: 'Te enviamos un correo para confirmar tu cuenta.', data: null, meta: {} },
    } as Awaited<ReturnType<typeof authService.register>>);
    const { wrapper, router } = await mountAt(RegisterForm, '/auth/register');
    expect(wrapper.get<HTMLInputElement>('input[name="username"]').element.required).toBe(true);
    await wrapper.get('input[name="name"]').setValue('Learner');
    await wrapper.get('input[name="username"]').setValue('learner');
    await wrapper.get('input[name="email"]').setValue('learner@example.test');
    await wrapper.get('input[name="password"]').setValue('long-password');
    await wrapper.get('input[name="password_confirmation"]').setValue('long-password');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(authService.register).toHaveBeenCalledExactlyOnceWith({
      name: 'Learner',
      username: 'learner',
      email: 'learner@example.test',
      password: 'long-password',
      password_confirmation: 'long-password',
    });
    expect(router.currentRoute.value.name).toBe('register-sent');
    expect(router.options.history.state).toMatchObject({
      email: 'learner@example.test',
      message: 'Te enviamos un correo para confirmar tu cuenta.',
    });
    expect(useAuthStore().isAuthenticated).toBe(false);
  });

  it('shows the email lowercased once the field is left', async () => {
    const { wrapper } = await mountAt(RegisterForm, '/auth/register');
    const email = wrapper.get<HTMLInputElement>('input[name="email"]');
    await email.setValue(' Learner@Example.TEST ');
    await email.trigger('blur');
    expect(email.element.value).toBe('learner@example.test');
  });

  it('associates field errors with inputs and lets the user reveal a password', async () => {
    vi.mocked(authService.register).mockRejectedValue({
      response: {
        status: 422,
        data: {
          detail: 'Revisa los datos.',
          errors: { username: ['El nombre de usuario es obligatorio.'] },
        },
      },
    });
    const { wrapper } = await mountAt(RegisterForm, '/auth/register');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.get('input[name="username"]').attributes('aria-invalid')).toBe('true');
    expect(wrapper.get('input[name="username"]').attributes('aria-describedby')).toBe(
      'register-username-error',
    );
    await wrapper.get('button[aria-label="Mostrar contraseña"]').trigger('click');
    expect(wrapper.get('input[name="password"]').attributes('type')).toBe('text');
  });
});

describe('CheckEmailPanel', () => {
  afterEach(() => vi.useRealTimers());

  async function mountSent(state: Record<string, string>) {
    const router = authRouter();
    await router.push({ name: 'register-sent', state });
    await router.isReady();
    const wrapper = mount(CheckEmailPanel, {
      props: { kind: 'verify' },
      global: { plugins: [router] },
    });
    await flushPromises();
    return { wrapper, router };
  }

  it('shows the address from history state and unlocks the resend after the wait', async () => {
    vi.useFakeTimers();
    vi.mocked(authService.resendVerification).mockResolvedValue({
      data: { message: 'Te reenviamos el enlace.', data: null, meta: {} },
    } as Awaited<ReturnType<typeof authService.resendVerification>>);
    const { wrapper } = await mountSent({
      email: 'learner@gmail.com',
      message: 'Te enviamos un correo.',
    });

    expect(wrapper.get('[role="status"]').text()).toContain('learner@gmail.com');
    expect(wrapper.get('a[href="https://mail.google.com/"]').text()).toContain('Abrir mi correo');
    const resend = wrapper.get<HTMLButtonElement>('button[type="button"]');
    expect(resend.text()).toBe('Reenviar en 0:45');
    expect(resend.element.disabled).toBe(true);

    await vi.advanceTimersByTimeAsync(45_000);
    expect(resend.text()).toBe('Reenviar enlace');
    await resend.trigger('click');
    await flushPromises();

    expect(authService.resendVerification).toHaveBeenCalledExactlyOnceWith('learner@gmail.com');
    expect(wrapper.text()).toContain('Te reenviamos el enlace.');
    expect(resend.element.disabled).toBe(true);
  });

  it('sends a visitor without a pending address back to the form', async () => {
    const { router } = await mountSent({});
    expect(router.currentRoute.value.name).toBe('register');
  });
});

describe('VerifyEmailStatus', () => {
  it('waits for an explicit click before confirming, then forwards the signed parameters', async () => {
    vi.mocked(authService.verifyEmail).mockResolvedValue({
      data: { message: 'Tu correo quedó confirmado.', data: null, meta: {} },
    } as Awaited<ReturnType<typeof authService.verifyEmail>>);
    const { wrapper } = await mountAt(
      VerifyEmailStatus,
      '/auth/verify-email?id=3&hash=abc&expires=123&signature=def',
      true,
    );
    await flushPromises();
    expect(authService.verifyEmail).not.toHaveBeenCalled();

    const confirm = wrapper.findAll('button').find((button) => button.text().includes('Confirmar mi correo'));
    await confirm!.trigger('click');
    await flushPromises();

    expect(authService.verifyEmail).toHaveBeenCalledExactlyOnceWith({
      id: '3',
      hash: 'abc',
      expires: '123',
      signature: 'def',
    });
    expect(wrapper.get('[role="status"]').text()).toContain('Tu correo quedó confirmado.');
    expect(wrapper.get('h1').element).toBe(document.activeElement);
  });

  it('reports an incomplete link without calling the API', async () => {
    const { wrapper } = await mountAt(VerifyEmailStatus, '/auth/verify-email?id=3&hash=abc');
    await flushPromises();

    expect(authService.verifyEmail).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('El enlace no es válido o ya expiró.');
    expect(wrapper.text()).not.toContain('Confirmar mi correo');
  });
});
