<script setup lang="ts">
import { onMounted, onUnmounted, reactive, ref } from 'vue'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractValidationErrors } from '@/shared/utils/http'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import SocialAuthButtons from '@/features/auth/components/SocialAuthButtons.vue'

const store = useAuthStore()

const form = reactive({
  name: '',
  username: '',
  email: '',
  password: '',
  password_confirmation: '',
})

const fieldErrors = ref<Record<string, string[]>>({})
const socialNotice = ref('')
// Set once the API accepted the registration: the form gives way to the "check your email" notice.
const sentMessage = ref('')

let noticeTimer: ReturnType<typeof setTimeout> | undefined
onMounted(() => store.clearError())
onUnmounted(() => {
  clearTimeout(noticeTimer)
  store.clearError()
})

function fieldError(field: string): string {
  return fieldErrors.value[field]?.[0] ?? ''
}

// Transient info notice that clears itself after 5s.
function showNotice(message: string) {
  socialNotice.value = message
  clearTimeout(noticeTimer)
  noticeTimer = setTimeout(() => (socialNotice.value = ''), 5000)
}

// Clear a field's error (and the general one) as soon as the user edits it.
function clearFieldError(field: string) {
  if (fieldErrors.value[field]) {
    const next = { ...fieldErrors.value }
    delete next[field]
    fieldErrors.value = next
  }
  if (store.error) store.error = ''
}

async function submit() {
  fieldErrors.value = {}
  try {
    const response = await store.register({
      name: form.name,
      username: form.username || undefined,
      email: form.email,
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
    sentMessage.value = response.message
  } catch (error) {
    fieldErrors.value = extractValidationErrors(error)
  }
}
</script>

<template>
  <div class="glass-panel mx-auto flex w-full max-w-md flex-col rounded-xl p-4 sm:p-6">
    <!-- Status dot -->
    <span
      class="mb-4 inline-block h-2.5 w-2.5 rounded-full bg-primary shadow-[0_0_10px_var(--color-primary)]"
    />

    <!-- Once registered, only the "check your email" notice remains: no social buttons or form. -->
    <div v-if="sentMessage" class="flex flex-col gap-4">
      <h1 class="text-3xl font-semibold tracking-tight text-on-surface">Revisa tu correo</h1>
      <AlertMessage :message="sentMessage" variant="success" icon="bi-envelope-check" />
      <p class="text-sm text-on-surface-variant">
        Abre el enlace que enviamos a <span class="font-medium text-on-surface">{{ form.email }}</span>
        para confirmar tu cuenta y después inicia sesión.
      </p>
    </div>

    <template v-else>
      <div class="mb-6 flex flex-col gap-2">
        <h1 class="text-3xl font-semibold tracking-tight text-on-surface">Crear cuenta</h1>
        <p class="text-sm text-on-surface-variant">
          Vence la <span class="font-medium text-on-surface">curva del olvido</span> y monitorea tu
          retención algorítmica real con FSRS.
        </p>
      </div>

      <div class="mb-6">
        <SocialAuthButtons :disabled="store.loading" @notice="showNotice" />
      </div>

      <AlertMessage v-if="socialNotice" :message="socialNotice" variant="info" class="mb-4" />
      <AlertMessage v-if="store.error" :message="store.error" variant="danger" class="mb-4" />

      <form class="flex flex-col gap-4" @submit.prevent="submit">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <BaseInput
            id="name"
            v-model="form.name"
            name="name"
            label="Nombre completo"
            placeholder="Linus Torvalds"
            autocomplete="name"
            :disabled="store.loading"
            :error="fieldError('name')"
            required
            @update:model-value="clearFieldError('name')"
          />
          <BaseInput
            id="username"
            v-model="form.username"
            name="username"
            label="Nombre de usuario"
            placeholder="dev_handle"
            prefix="@"
            autocomplete="username"
            :disabled="store.loading"
            :error="fieldError('username')"
            @update:model-value="clearFieldError('username')"
          />
        </div>

        <BaseInput
          id="email"
          v-model="form.email"
          name="email"
          type="email"
          label="Correo electrónico"
          placeholder="nombre@empresa.io"
          autocomplete="email"
          :disabled="store.loading"
          :error="fieldError('email')"
          required
          @update:model-value="clearFieldError('email')"
        />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <BaseInput
            id="password"
            v-model="form.password"
            name="password"
            type="password"
            label="Contraseña"
            placeholder="Mínimo 8 caracteres"
            autocomplete="new-password"
            :disabled="store.loading"
            :error="fieldError('password')"
            required
            minlength="8"
            @update:model-value="clearFieldError('password')"
          />
          <BaseInput
            id="password_confirmation"
            v-model="form.password_confirmation"
            name="password_confirmation"
            type="password"
            label="Confirmar contraseña"
            placeholder="Repite tu contraseña"
            autocomplete="new-password"
            :disabled="store.loading"
            :error="fieldError('password_confirmation')"
            required
            minlength="8"
            @update:model-value="clearFieldError('password_confirmation')"
          />
        </div>

        <div class="pt-2">
          <BaseButton
            type="submit"
            variant="primary"
            icon="bi-arrow-right"
            block
            :loading="store.loading"
          >
            Crear cuenta en Corex
          </BaseButton>
        </div>
      </form>
    </template>

    <p class="mt-6 text-center text-xs text-on-surface-variant">
      ¿Ya tienes cuenta?
      <RouterLink
        :to="{ name: 'login' }"
        class="ml-1 font-medium text-on-surface underline transition-colors hover:text-primary"
      >
        Iniciar sesión
      </RouterLink>
    </p>
  </div>
</template>
