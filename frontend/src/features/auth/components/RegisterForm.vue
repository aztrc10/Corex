<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';

import { useAuthStore } from '@/features/auth/stores/authStore';
import { normalizeEmail } from '@/features/auth/utils/email';
import { extractValidationErrors } from '@/shared/utils/http';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue';
import AuthScreenHeader from '@/features/auth/components/AuthScreenHeader.vue';
import PasswordStrengthMeter from '@/features/auth/components/PasswordStrengthMeter.vue';
import SocialAuthButtons from '@/features/auth/components/SocialAuthButtons.vue';

const router = useRouter();
const store = useAuthStore();

const form = reactive({
  name: '',
  username: '',
  email: '',
  password: '',
  password_confirmation: '',
});
const fieldErrors = ref<Record<string, string[]>>({});
const socialNotice = ref('');

onMounted(() => store.clearError());

function clearFieldError(field: string) {
  delete fieldErrors.value[field];
  store.clearError();
}

async function submit() {
  if (store.loading) return;
  fieldErrors.value = {};
  try {
    const response = await store.register({ ...form });
    await router.push({
      name: 'register-sent',
      state: { email: form.email, message: response.message },
    });
  } catch (error) {
    fieldErrors.value = extractValidationErrors(error);
  }
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <AuthScreenHeader title="Crea tu cuenta">
      Vence la <strong class="font-semibold text-on-surface">curva del olvido</strong> y monitorea
      tu retención algorítmica real con FSRS.
    </AuthScreenHeader>

    <SocialAuthButtons :disabled="store.loading" @notice="socialNotice = $event" />

    <div v-if="socialNotice || store.error" aria-live="polite" class="flex flex-col gap-3">
      <AlertMessage v-if="socialNotice" :message="socialNotice" variant="info" />
      <AlertMessage v-if="store.error" :message="store.error" variant="danger" />
    </div>

    <form class="flex flex-col gap-6" @submit.prevent="submit">
      <div class="flex flex-col gap-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <BaseInput
            id="register-name"
            v-model="form.name"
            size="lg"
            name="name"
            label="Nombre completo"
            placeholder="Linus Torvalds"
            autocomplete="name"
            :disabled="store.loading"
            :error="fieldErrors.name?.[0]"
            maxlength="100"
            required
            @update:model-value="clearFieldError('name')"
          />
          <BaseInput
            id="register-username"
            v-model="form.username"
            size="lg"
            name="username"
            label="Nombre de usuario"
            prefix="@"
            placeholder="dev_handle"
            autocomplete="username"
            :disabled="store.loading"
            :error="fieldErrors.username?.[0]"
            maxlength="50"
            required
            @update:model-value="clearFieldError('username')"
          />
        </div>
        <BaseInput
          id="register-email"
          v-model="form.email"
          size="lg"
          name="email"
          type="email"
          label="Correo electrónico"
          placeholder="nombre@empresa.io"
          autocomplete="email"
          :disabled="store.loading"
          :error="fieldErrors.email?.[0]"
          maxlength="150"
          required
          @update:model-value="clearFieldError('email')"
          @blur="form.email = normalizeEmail(form.email)"
        />
        <BaseInput
          id="register-password"
          v-model="form.password"
          size="lg"
          name="password"
          type="password"
          label="Contraseña"
          placeholder="Mínimo 8 caracteres"
          autocomplete="new-password"
          revealable
          :disabled="store.loading"
          :error="fieldErrors.password?.[0]"
          minlength="8"
          maxlength="255"
          required
          @update:model-value="clearFieldError('password')"
        >
          <PasswordStrengthMeter :password="form.password" />
        </BaseInput>
        <BaseInput
          id="register-confirmation"
          v-model="form.password_confirmation"
          size="lg"
          name="password_confirmation"
          type="password"
          label="Confirmar contraseña"
          placeholder="Repite tu contraseña"
          autocomplete="new-password"
          revealable
          :disabled="store.loading"
          :error="fieldErrors.password_confirmation?.[0]"
          required
          @update:model-value="clearFieldError('password_confirmation')"
        />
      </div>
      <div class="flex flex-col gap-4">
        <BaseButton type="submit" size="lg" icon="bi-arrow-right" block :loading="store.loading"
          >Crear cuenta</BaseButton
        >
        <!-- New tab, so reading the documents never loses what was typed in the form. -->
        <p class="text-center text-xs leading-relaxed text-on-surface-muted">
          Al crear tu cuenta aceptas los
          <RouterLink
            :to="{ name: 'terms' }"
            target="_blank"
            class="focus-ring rounded-sm text-on-surface-variant underline underline-offset-2 hover:text-on-surface max-sm:touch-target"
            >Términos de uso<span class="sr-only"> (se abre en otra pestaña)</span></RouterLink
          >
          y el
          <RouterLink
            :to="{ name: 'privacy' }"
            target="_blank"
            class="focus-ring rounded-sm text-on-surface-variant underline underline-offset-2 hover:text-on-surface max-sm:touch-target"
            >Aviso de privacidad<span class="sr-only"> (se abre en otra pestaña)</span></RouterLink
          >.
        </p>
      </div>
    </form>
  </div>
</template>
