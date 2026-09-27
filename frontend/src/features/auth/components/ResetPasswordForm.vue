<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';

import { useAuthStore } from '@/features/auth/stores/authStore';
import { extractValidationErrors } from '@/shared/utils/http';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue';
import AuthActionLink from '@/features/auth/components/AuthActionLink.vue';
import AuthBackLink from '@/features/auth/components/AuthBackLink.vue';
import AuthCrossfade from '@/features/auth/components/AuthCrossfade.vue';
import AuthScreenHeader from '@/features/auth/components/AuthScreenHeader.vue';
import AuthStatusView from '@/features/auth/components/AuthStatusView.vue';
import PasswordStrengthMeter from '@/features/auth/components/PasswordStrengthMeter.vue';

const route = useRoute();
const store = useAuthStore();

const token = computed(() => (typeof route.query.token === 'string' ? route.query.token : ''));
const email = computed(() => (typeof route.query.email === 'string' ? route.query.email : ''));
const form = reactive({ password: '', password_confirmation: '' });
const fieldErrors = ref<Record<string, string[]>>({});
const doneMessage = ref('');
const invalidLink = computed(
  () =>
    !/^[a-f0-9]{64}$/.test(token.value) || !email.value || Boolean(fieldErrors.value.token?.length),
);

onMounted(() => {
  store.resetError = '';
});

async function submit() {
  if (store.resetLoading || invalidLink.value) return;
  fieldErrors.value = {};
  try {
    doneMessage.value = await store.resetPassword({
      token: token.value,
      email: email.value,
      ...form,
    });
  } catch (failure) {
    fieldErrors.value = extractValidationErrors(failure);
  }
}
</script>

<template>
  <AuthCrossfade stage="step">
    <AuthStatusView
      v-if="doneMessage"
      key="done"
      title="Contraseña actualizada"
      :description="doneMessage"
      icon="bi-shield-check"
      variant="success"
    >
      <AuthActionLink :to="{ name: 'login' }"
        >Iniciar sesión <i class="bi bi-arrow-right" aria-hidden="true"
      /></AuthActionLink>
    </AuthStatusView>

    <AuthStatusView
      v-else-if="invalidLink"
      key="invalid"
      title="Enlace no válido"
      :description="fieldErrors.token?.[0] ?? 'El enlace no es válido o ya expiró.'"
      icon="bi-link-45deg"
      variant="danger"
    >
      <AuthActionLink :to="{ name: 'forgot-password' }" variant="secondary"
        >Pedir un enlace nuevo</AuthActionLink
      >
      <AuthBackLink />
    </AuthStatusView>

    <div v-else key="form" class="flex flex-col gap-7">
      <AuthScreenHeader title="Nueva contraseña">
        Para la cuenta <strong class="font-semibold text-on-surface">{{ email }}</strong
        >.
      </AuthScreenHeader>

      <AlertMessage v-if="store.resetError" :message="store.resetError" variant="danger" />

      <form class="flex flex-col gap-6" @submit.prevent="submit">
        <div class="flex flex-col gap-4">
          <BaseInput
            id="reset-password"
            v-model="form.password"
            size="lg"
            name="password"
            type="password"
            label="Contraseña nueva"
            placeholder="Mínimo 8 caracteres"
            autocomplete="new-password"
            revealable
            :disabled="store.resetLoading"
            :error="fieldErrors.password?.[0]"
            minlength="8"
            maxlength="255"
            required
            @update:model-value="fieldErrors.password = []"
          >
            <PasswordStrengthMeter :password="form.password" />
          </BaseInput>
          <BaseInput
            id="reset-confirmation"
            v-model="form.password_confirmation"
            size="lg"
            name="password_confirmation"
            type="password"
            label="Confirmar contraseña"
            placeholder="Repite tu contraseña"
            autocomplete="new-password"
            revealable
            :disabled="store.resetLoading"
            :error="fieldErrors.password_confirmation?.[0]"
            required
            @update:model-value="fieldErrors.password_confirmation = []"
          />
        </div>
        <BaseButton type="submit" size="lg" block :loading="store.resetLoading"
          >Guardar contraseña</BaseButton
        >
      </form>

      <AuthBackLink />
    </div>
  </AuthCrossfade>
</template>
