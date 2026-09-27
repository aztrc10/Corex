<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractApiError } from '@/shared/utils/http'
import AuthActionLink from '@/features/auth/components/AuthActionLink.vue'
import AuthCrossfade from '@/features/auth/components/AuthCrossfade.vue'
import AuthStatusView from '@/features/auth/components/AuthStatusView.vue'

const route = useRoute()
const store = useAuthStore()
const status = ref<'loading' | 'ok' | 'error'>('loading')
const message = ref('')

function queryValue(key: string): string {
  const value = route.query[key]
  return typeof value === 'string' ? value : ''
}

onMounted(async () => {
  const params = {
    id: queryValue('id'),
    hash: queryValue('hash'),
    expires: queryValue('expires'),
    signature: queryValue('signature'),
  }
  if (Object.values(params).some((value) => !value)) {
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
  <AuthCrossfade stage="step">
    <div
      v-if="status === 'loading'"
      key="loading"
      class="flex flex-col items-center gap-5 py-10 text-center"
    >
      <span
        class="size-9 animate-spin rounded-full border-3 border-telemetry-cyan/20 border-t-telemetry-cyan [animation-duration:800ms] motion-reduce:animate-none"
        aria-hidden="true"
      />
      <p class="text-sm text-on-surface-variant" role="status" aria-live="polite">
        Confirmando tu correo…
      </p>
    </div>

    <AuthStatusView
      v-else-if="status === 'ok'"
      key="ok"
      title="Correo confirmado"
      :description="message"
      icon="bi-patch-check"
      variant="success"
    >
      <AuthActionLink :to="{ name: 'login' }"
        >Iniciar sesión <i class="bi bi-arrow-right" aria-hidden="true"
      /></AuthActionLink>
    </AuthStatusView>

    <AuthStatusView
      v-else
      key="error"
      title="No pudimos confirmar tu correo"
      icon="bi-exclamation-triangle"
      variant="danger"
    >
      <template #description>
        {{ message }} Inicia sesión con tu correo y contraseña para pedir un enlace nuevo.
      </template>
      <AuthActionLink :to="{ name: 'login' }" variant="secondary"
        >Ir a iniciar sesión</AuthActionLink
      >
    </AuthStatusView>
  </AuthCrossfade>
</template>
