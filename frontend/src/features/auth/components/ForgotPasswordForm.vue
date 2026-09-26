<script setup lang="ts">
import { ref } from 'vue'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractApiError, extractValidationErrors } from '@/shared/utils/http'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'

const store = useAuthStore()

const email = ref('')
const loading = ref(false)
const error = ref('')
const fieldErrors = ref<Record<string, string[]>>({})
// The API answers the same whether or not the email exists, so this is always a neutral notice.
const sentMessage = ref('')

async function submit() {
  loading.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    sentMessage.value = await store.forgotPassword(email.value)
  } catch (failure) {
    fieldErrors.value = extractValidationErrors(failure)
    error.value = extractApiError(failure, 'No pudimos enviar el enlace.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="glass-panel mx-auto flex w-full max-w-md flex-col rounded-xl p-4 sm:p-6">
    <div class="mb-6 flex flex-col gap-2">
      <h1 class="text-3xl font-semibold tracking-tight text-on-surface">Recuperar contraseña</h1>
      <p class="text-sm text-on-surface-variant">
        Escribe tu correo y te enviaremos un enlace para crear una contraseña nueva.
      </p>
    </div>

    <AlertMessage v-if="sentMessage" :message="sentMessage" variant="success" title="Revisa tu correo" />

    <form v-else class="flex flex-col gap-4" @submit.prevent="submit">
      <AlertMessage v-if="error" :message="error" variant="danger" />
      <BaseInput
        id="email"
        v-model="email"
        name="email"
        type="email"
        label="Correo electrónico"
        placeholder="nombre@empresa.io"
        autocomplete="email"
        :disabled="loading"
        :error="fieldErrors.email?.[0] ?? ''"
        required
      />
      <BaseButton type="submit" variant="primary" icon="bi-envelope" block :loading="loading">
        Enviar enlace
      </BaseButton>
    </form>

    <p class="mt-6 text-center text-xs text-on-surface-variant">
      <RouterLink
        :to="{ name: 'login' }"
        class="font-medium text-on-surface underline transition-colors hover:text-primary"
      >
        Volver a iniciar sesión
      </RouterLink>
    </p>
  </div>
</template>
