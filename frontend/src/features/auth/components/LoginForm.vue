<script setup lang="ts">
import { onMounted, onUnmounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractValidationErrors, normalizeApiError } from '@/shared/utils/http'
import { safeInternalRedirect } from '@/shared/utils/redirect'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseSwitch from '@/shared/components/ui/BaseSwitch.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'

const route = useRoute()
const router = useRouter()
const store = useAuthStore()

const form = reactive({
  email: '',
  password: '',
  remember: false,
})

const fieldErrors = ref<Record<string, string[]>>({})
const notice = ref('')
// The password was right but the email is not confirmed yet: offer to resend the link.
const unverified = ref(false)
const resending = ref(false)

let noticeTimer: ReturnType<typeof setTimeout> | undefined
onMounted(() => {
  store.clearError()
  notice.value = store.takeSessionNotice()
})
onUnmounted(() => {
  clearTimeout(noticeTimer)
  store.clearError()
})

function fieldError(field: string): string {
  return fieldErrors.value[field]?.[0] ?? ''
}

// Transient info notice that clears itself after 5s.
function showNotice(message: string) {
  notice.value = message
  clearTimeout(noticeTimer)
  noticeTimer = setTimeout(() => (notice.value = ''), 5000)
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
  notice.value = ''
  unverified.value = false
  try {
    await store.login({ email: form.email, password: form.password, remember: form.remember })
    router.push(safeInternalRedirect(route.query.redirect) ?? { name: 'dashboard' })
  } catch (error) {
    fieldErrors.value = extractValidationErrors(error)
    unverified.value = Boolean(normalizeApiError(error).type?.endsWith('/email-not-verified'))
  }
}

async function resendVerification() {
  resending.value = true
  try {
    showNotice(await store.resendVerification(form.email))
    unverified.value = false
  } finally {
    resending.value = false
  }
}
</script>

<template>
  <div class="glass-panel mx-auto flex w-full max-w-md flex-col rounded-xl p-4 sm:p-6">
    <span
      class="mb-4 inline-block h-2.5 w-2.5 rounded-full bg-primary shadow-[0_0_10px_var(--color-primary)]"
    />

    <div class="mb-6 flex flex-col gap-2">
      <h1 class="text-3xl font-semibold tracking-tight text-on-surface">Bienvenido de nuevo</h1>
      <p class="text-sm text-on-surface-variant">
        Reanuda tu entrenamiento y mantén tu
        <span class="font-medium text-on-surface">retención algorítmica</span> al día con FSRS.
      </p>
    </div>

    <AlertMessage v-if="notice" :message="notice" variant="info" class="mb-4" />
    <AlertMessage v-if="store.error" :message="store.error" variant="danger" class="mb-4" />
    <div v-if="unverified" class="mb-4">
      <BaseButton
        variant="ghost"
        icon="bi-envelope"
        block
        :loading="resending"
        @click="resendVerification"
      >
        Reenviar correo de confirmación
      </BaseButton>
    </div>

    <form class="flex flex-col gap-4" @submit.prevent="submit">
      <BaseInput
        id="email"
        v-model="form.email"
        name="email"
        type="email"
        label="Correo electrónico"
        placeholder="nombre@empresa.io"
        autocomplete="username"
        :disabled="store.loading"
        :error="fieldError('email')"
        required
        @update:model-value="clearFieldError('email')"
      />

      <BaseInput
        id="password"
        v-model="form.password"
        name="password"
        type="password"
        label="Contraseña"
        placeholder="Tu contraseña"
        autocomplete="current-password"
        :disabled="store.loading"
        :error="fieldError('password')"
        required
        @update:model-value="clearFieldError('password')"
      />

      <div class="flex items-center justify-between">
        <BaseSwitch v-model="form.remember" label="Recordarme" :disabled="store.loading" />
        <RouterLink
          :to="{ name: 'forgot-password' }"
          class="-my-2 inline-flex min-h-11 items-center py-2 text-xs text-on-surface-variant underline-offset-2 transition-colors hover:text-primary hover:underline sm:my-0 sm:min-h-0 sm:py-0"
        >
          ¿Olvidaste tu contraseña?
        </RouterLink>
      </div>

      <div class="pt-2">
        <BaseButton
          type="submit"
          variant="primary"
          icon="bi-arrow-right"
          block
          :loading="store.loading"
        >
          Iniciar sesión
        </BaseButton>
      </div>
    </form>

    <p class="mt-6 text-center text-xs text-on-surface-variant">
      ¿No tienes cuenta?
      <RouterLink
        :to="{ name: 'register' }"
        class="ml-1 font-medium text-on-surface underline transition-colors hover:text-primary"
      >
        Crear cuenta
      </RouterLink>
    </p>
  </div>
</template>
