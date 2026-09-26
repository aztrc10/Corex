<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractApiError } from '@/shared/utils/http'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'

const route = useRoute()
const store = useAuthStore()

const status = ref<'loading' | 'ok' | 'error'>('loading')
const message = ref('')

function queryValue(key: string): string {
  const value = route.query[key]
  return typeof value === 'string' ? value : ''
}

// The emailed link carries the signed parameters; forward them untouched to the API.
onMounted(async () => {
  const params = {
    id: queryValue('id'),
    hash: queryValue('hash'),
    expires: queryValue('expires'),
    signature: queryValue('signature'),
  }

  if (Object.values(params).some((value) => value === '')) {
    status.value = 'error'
    message.value = 'El enlace no es válido o ya expiró.'
    return
  }

  try {
    message.value = await store.verifyEmail(params)
    status.value = 'ok'
  } catch (error) {
    message.value = extractApiError(error, 'El enlace no es válido o ya expiró.')
    status.value = 'error'
  }
})
</script>

<template>
  <div class="glass-panel mx-auto flex w-full max-w-md flex-col gap-4 rounded-xl p-4 sm:p-6">
    <h1 class="text-3xl font-semibold tracking-tight text-on-surface">Confirmar correo</h1>

    <p v-if="status === 'loading'" class="text-sm text-on-surface-variant" aria-live="polite">
      Confirmando tu correo…
    </p>

    <template v-else-if="status === 'ok'">
      <AlertMessage :message="message" variant="success" />
      <RouterLink :to="{ name: 'login' }">
        <BaseButton variant="primary" icon="bi-arrow-right" block>Iniciar sesión</BaseButton>
      </RouterLink>
    </template>

    <template v-else>
      <AlertMessage :message="message" variant="danger" />
      <p class="text-sm text-on-surface-variant">
        Inicia sesión con tu correo y contraseña para pedir un enlace nuevo.
      </p>
      <RouterLink :to="{ name: 'login' }">
        <BaseButton variant="ghost" icon="bi-arrow-right" block>Ir a iniciar sesión</BaseButton>
      </RouterLink>
    </template>
  </div>
</template>
