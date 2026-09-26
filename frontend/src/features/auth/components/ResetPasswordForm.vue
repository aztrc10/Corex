<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractApiError, extractValidationErrors } from '@/shared/utils/http'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'

const route = useRoute()
const store = useAuthStore()

// Both come from the emailed link; without them there is nothing to reset.
const token = computed(() => (typeof route.query.token === 'string' ? route.query.token : ''))
const email = computed(() => (typeof route.query.email === 'string' ? route.query.email : ''))

const form = reactive({ password: '', password_confirmation: '' })
const loading = ref(false)
const error = ref('')
const fieldErrors = ref<Record<string, string[]>>({})
const doneMessage = ref('')

async function submit() {
  loading.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    doneMessage.value = await store.resetPassword({
      token: token.value,
      email: email.value,
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
  } catch (failure) {
    fieldErrors.value = extractValidationErrors(failure)
    error.value = fieldErrors.value.token?.[0] ?? extractApiError(failure, 'No pudimos restablecer tu contraseña.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="glass-panel mx-auto flex w-full max-w-md flex-col rounded-xl p-4 sm:p-6">
    <div class="mb-6 flex flex-col gap-2">
      <h1 class="text-3xl font-semibold tracking-tight text-on-surface">Nueva contraseña</h1>
      <p v-if="email" class="text-sm text-on-surface-variant">
        Para la cuenta <span class="font-medium text-on-surface">{{ email }}</span>.
      </p>
    </div>

    <div v-if="doneMessage" class="flex flex-col gap-4">
      <AlertMessage :message="doneMessage" variant="success" />
      <RouterLink :to="{ name: 'login' }">
        <BaseButton variant="primary" icon="bi-arrow-right" block>Iniciar sesión</BaseButton>
      </RouterLink>
    </div>

    <div v-else-if="!token || !email" class="flex flex-col gap-4">
      <AlertMessage message="El enlace no es válido o ya expiró." variant="danger" />
      <RouterLink :to="{ name: 'forgot-password' }">
        <BaseButton variant="ghost" icon="bi-envelope" block>Pedir un enlace nuevo</BaseButton>
      </RouterLink>
    </div>

    <form v-else class="flex flex-col gap-4" @submit.prevent="submit">
      <AlertMessage v-if="error" :message="error" variant="danger" />
      <BaseInput
        id="password"
        v-model="form.password"
        name="password"
        type="password"
        label="Contraseña nueva"
        placeholder="Mínimo 8 caracteres"
        autocomplete="new-password"
        :disabled="loading"
        :error="fieldErrors.password?.[0] ?? ''"
        required
        minlength="8"
      />
      <BaseInput
        id="password_confirmation"
        v-model="form.password_confirmation"
        name="password_confirmation"
        type="password"
        label="Confirmar contraseña"
        placeholder="Repite tu contraseña"
        autocomplete="new-password"
        :disabled="loading"
        required
        minlength="8"
      />
      <BaseButton type="submit" variant="primary" icon="bi-check2" block :loading="loading">
        Guardar contraseña
      </BaseButton>
    </form>
  </div>
</template>
