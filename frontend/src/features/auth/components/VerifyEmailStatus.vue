<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractApiError } from '@/shared/utils/http'
import AuthActionLink from '@/features/auth/components/AuthActionLink.vue'
import AuthCrossfade from '@/features/auth/components/AuthCrossfade.vue'
import AuthStatusView from '@/features/auth/components/AuthStatusView.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'

const INVALID_LINK = 'El enlace no es válido o ya expiró.'

const route = useRoute()
const store = useAuthStore()
const status = ref<'idle' | 'loading' | 'ok' | 'error'>('idle')
const message = ref('')

function queryValue(key: string): string {
  const value = route.query[key]
  return typeof value === 'string' ? value : ''
}

const params = computed(() => ({
  id: queryValue('id'),
  hash: queryValue('hash'),
  expires: queryValue('expires'),
  signature: queryValue('signature'),
}))
const linkIsComplete = computed(() => Object.values(params.value).every(Boolean))

// Mail scanners open links in headless browsers, so the account is confirmed only on an explicit click.
async function confirmEmail() {
  status.value = 'loading'
  try {
    message.value = await store.verifyEmail(params.value)
    status.value = 'ok'
  } catch (error) {
    message.value = extractApiError(error, INVALID_LINK)
    status.value = 'error'
  }
}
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
      v-else-if="status === 'error' || !linkIsComplete"
      key="error"
      title="No pudimos confirmar tu correo"
      icon="bi-exclamation-triangle"
      variant="danger"
    >
      <template #description>
        {{ message || INVALID_LINK }} Inicia sesión con tu correo y contraseña para pedir un enlace
        nuevo.
      </template>
      <AuthActionLink :to="{ name: 'login' }" variant="secondary"
        >Ir a iniciar sesión</AuthActionLink
      >
    </AuthStatusView>

    <AuthStatusView
      v-else
      key="idle"
      title="Confirma tu correo"
      description="Toca el botón para terminar de activar tu cuenta."
      icon="bi-envelope-check"
    >
      <BaseButton size="lg" icon="bi-arrow-right" block @click="confirmEmail">
        Confirmar mi correo
      </BaseButton>
    </AuthStatusView>
  </AuthCrossfade>
</template>
