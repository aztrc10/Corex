<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { useCountdown } from '@/features/auth/composables/useCountdown'
import { webmailUrl } from '@/features/auth/utils/webmail'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import AuthActionLink from '@/features/auth/components/AuthActionLink.vue'
import AuthBackLink from '@/features/auth/components/AuthBackLink.vue'
import AuthStatusView from '@/features/auth/components/AuthStatusView.vue'

/** `reset` follows a forgot-password request; `verify` follows a registration. */
const props = defineProps<{ kind: 'reset' | 'verify' }>()

const RESEND_WAIT_SECONDS = 45

const router = useRouter()
const store = useAuthStore()
const { label: countdownLabel, ready: canResend, start: startCountdown } = useCountdown()

// The form hands the address over in history state, so it never lands in the URL or the logs.
const sent = router.options.history.state as { email?: unknown; message?: unknown }
const email = typeof sent.email === 'string' ? sent.email : ''
const message = typeof sent.message === 'string' ? sent.message : ''
const inbox = webmailUrl(email)
const resendNotice = ref('')

const copy = computed(() =>
  props.kind === 'reset'
    ? { title: 'Revisa tu correo', icon: 'bi-envelope-check', form: 'forgot-password' }
    : { title: 'Confirma tu correo', icon: 'bi-envelope-paper', form: 'register' },
)

onMounted(() => {
  if (!email) {
    router.replace({ name: copy.value.form })
    return
  }
  store.clearError()
  startCountdown(RESEND_WAIT_SECONDS)
})

async function resend() {
  if (!canResend.value || store.mailLoading) return
  resendNotice.value = ''
  try {
    resendNotice.value =
      props.kind === 'reset'
        ? await store.forgotPassword(email)
        : await store.resendVerification(email)
    startCountdown(RESEND_WAIT_SECONDS)
  } catch {
    // The store owns the request error; the server's rate limit stays authoritative.
  }
}
</script>

<template>
  <AuthStatusView v-if="email" :title="copy.title" :icon="copy.icon">
    <template #description>
      {{ message }} Revisa la bandeja de
      <strong class="font-semibold text-on-surface">{{ email }}</strong
      >.
    </template>

    <AuthActionLink v-if="inbox" :href="inbox" variant="secondary">
      <i class="bi bi-box-arrow-up-right" aria-hidden="true" />
      Abrir mi correo
    </AuthActionLink>

    <div v-if="resendNotice || store.mailError" aria-live="polite" class="flex flex-col gap-3">
      <AlertMessage v-if="resendNotice" :message="resendNotice" variant="info" />
      <AlertMessage v-if="store.mailError" :message="store.mailError" variant="danger" />
    </div>

    <p class="flex items-center justify-center gap-1.5 text-[13px] text-on-surface-muted">
      ¿No te llegó?
      <button
        type="button"
        class="focus-ring touch-target rounded-md p-1 font-semibold tabular-nums text-primary-accent transition-colors duration-150 hover:text-on-surface disabled:cursor-not-allowed disabled:text-on-surface-muted"
        :disabled="!canResend || store.mailLoading"
        @click="resend"
      >
        {{
          store.mailLoading
            ? 'Solicitando…'
            : canResend
              ? 'Reenviar enlace'
              : `Reenviar en ${countdownLabel}`
        }}
      </button>
    </p>

    <AuthBackLink />
  </AuthStatusView>
</template>
