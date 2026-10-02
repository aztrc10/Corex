<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { useAuthStore } from '@/features/auth/stores/authStore';
import { useCountdown } from '@/features/auth/composables/useCountdown';
import { normalizeEmail } from '@/features/auth/utils/email';
import { homeRouteFor } from '@/app/router/guards';
import { normalizeApiError } from '@/shared/utils/http';
import { safeInternalRedirect } from '@/shared/utils/redirect';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseSwitch from '@/shared/components/ui/BaseSwitch.vue';
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue';
import AuthScreenHeader from '@/features/auth/components/AuthScreenHeader.vue';
import SocialAuthButtons from '@/features/auth/components/SocialAuthButtons.vue';

const route = useRoute();
const router = useRouter();
const store = useAuthStore();
const { label: retryLabel, ready: canSubmit, until: lockUntil } = useCountdown();

const form = reactive({ email: '', password: '', remember: false });
const fieldErrors = ref<Record<string, string[]>>({});
const notice = ref('');
const resendNotice = ref('');
const unverified = ref(false);

onMounted(() => {
  store.clearError();
  notice.value = store.takeSessionNotice();
});

// The store keeps the wait, so coming back from another screen resumes it.
watch(
  () => store.loginRetryAt,
  (retryAt) => lockUntil(retryAt),
  { immediate: true },
);

// The rate-limit alert goes stale once the wait is over.
watch(canSubmit, (ready) => {
  if (ready) store.clearError();
});

function clearFieldError(field: string) {
  delete fieldErrors.value[field];
  store.clearError();
  if (field === 'email') {
    unverified.value = false;
    resendNotice.value = '';
  }
}

async function submit() {
  if (store.loading || !canSubmit.value) return;
  fieldErrors.value = {};
  notice.value = '';
  resendNotice.value = '';
  unverified.value = false;
  try {
    await store.login({ ...form });
    const redirect = safeInternalRedirect(route.query.redirect);
    const requiredRole = redirect
      ? router.resolve(redirect).matched.find((record) => record.meta.role)?.meta.role
      : null;
    const destination =
      redirect && (!requiredRole || requiredRole === store.user?.role)
        ? redirect
        : homeRouteFor(store.user?.role ?? null);

    await router.push(destination);
  } catch (error) {
    const failure = normalizeApiError(error);
    fieldErrors.value = failure.fields;
    unverified.value = Boolean(failure.type?.endsWith('/email-not-verified'));
  }
}

async function resendVerification() {
  if (store.mailLoading) return;
  store.clearError();
  try {
    resendNotice.value = await store.resendVerification(form.email);
    unverified.value = false;
  } catch {
    // The store owns the request error.
  }
}
</script>

<template>
  <div class="flex flex-col gap-7">
    <AuthScreenHeader title="Bienvenido de nuevo" />

    <div
      v-if="notice || resendNotice || store.error || store.mailError || unverified"
      aria-live="polite"
      class="flex flex-col gap-3"
    >
      <AlertMessage v-if="notice" :message="notice" variant="info" />
      <AlertMessage
        v-if="resendNotice"
        :key="resendNotice"
        :message="resendNotice"
        variant="info"
        :auto-dismiss-ms="5000"
        @dismiss="resendNotice = ''"
      />
      <AlertMessage v-if="store.error" :message="store.error" variant="danger" />
      <AlertMessage v-if="store.mailError" :message="store.mailError" variant="danger" />
      <BaseButton
        v-if="unverified"
        variant="secondary"
        size="lg"
        icon="bi-envelope"
        icon-position="leading"
        block
        :loading="store.mailLoading"
        @click="resendVerification"
      >
        Reenviar correo de confirmación
      </BaseButton>
    </div>

    <div class="flex flex-col gap-4">
      <form class="flex flex-col gap-7" @submit.prevent="submit">
        <div class="flex flex-col gap-4">
          <BaseInput
            id="login-email"
            v-model="form.email"
            size="lg"
            name="email"
            type="email"
            label="Correo"
            placeholder="nombre@empresa.io"
            autocomplete="username"
            :disabled="store.loading"
            :error="fieldErrors.email?.[0]"
            required
            @update:model-value="clearFieldError('email')"
            @blur="form.email = normalizeEmail(form.email)"
          />
          <BaseInput
            id="login-password"
            v-model="form.password"
            size="lg"
            name="password"
            type="password"
            label="Contraseña"
            placeholder="••••••••"
            autocomplete="current-password"
            revealable
            :disabled="store.loading"
            :error="fieldErrors.password?.[0]"
            required
            @update:model-value="clearFieldError('password')"
          >
            <template #label-action>
              <RouterLink
                :to="{ name: 'forgot-password' }"
                class="focus-ring touch-target rounded-md text-xs text-primary-accent transition-colors duration-150 hover:text-on-surface"
                >¿La olvidaste?</RouterLink
              >
            </template>
          </BaseInput>
          <BaseSwitch
            v-model="form.remember"
            label="Mantener sesión iniciada"
            :disabled="store.loading"
          />
        </div>
        <BaseButton
          type="submit"
          size="lg"
          :icon="canSubmit ? 'bi-arrow-right' : ''"
          block
          :loading="store.loading"
          :disabled="!canSubmit"
          >{{ canSubmit ? 'Entrar' : `Reintenta en ${retryLabel}` }}</BaseButton
        >
      </form>
      <SocialAuthButtons mode="login" :disabled="store.loading" @notice="notice = $event" />
    </div>
  </div>
</template>
