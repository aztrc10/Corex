<script setup lang="ts">
import { reactive, ref } from 'vue'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { extractApiError, extractValidationErrors } from '@/shared/utils/http'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'

const store = useAuthStore()

const form = reactive({ current_password: '', password: '', password_confirmation: '' })
const loading = ref(false)
const error = ref('')
const success = ref('')
const fieldErrors = ref<Record<string, string[]>>({})

function fieldError(field: string): string {
  return fieldErrors.value[field]?.[0] ?? ''
}

async function submit() {
  loading.value = true
  error.value = ''
  success.value = ''
  fieldErrors.value = {}
  try {
    success.value = await store.updatePassword({ ...form })
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
  } catch (failure) {
    fieldErrors.value = extractValidationErrors(failure)
    error.value = extractApiError(failure, 'No pudimos cambiar tu contraseña.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <form class="flex flex-col gap-4" @submit.prevent="submit">
    <AlertMessage v-if="success" :message="success" variant="success" />
    <AlertMessage v-if="error" :message="error" variant="danger" />

    <BaseInput
      id="current_password"
      v-model="form.current_password"
      name="current_password"
      type="password"
      label="Contraseña actual"
      autocomplete="current-password"
      :disabled="loading"
      :error="fieldError('current_password')"
      required
    />
    <BaseInput
      id="new_password"
      v-model="form.password"
      name="password"
      type="password"
      label="Contraseña nueva"
      placeholder="Mínimo 8 caracteres"
      autocomplete="new-password"
      :disabled="loading"
      :error="fieldError('password')"
      required
      minlength="8"
    />
    <BaseInput
      id="new_password_confirmation"
      v-model="form.password_confirmation"
      name="password_confirmation"
      type="password"
      label="Confirmar contraseña nueva"
      autocomplete="new-password"
      :disabled="loading"
      required
      minlength="8"
    />

    <p class="text-xs text-on-surface-variant">
      Al cambiarla cerraremos tus sesiones en otros dispositivos; esta seguirá abierta.
    </p>

    <div>
      <BaseButton type="submit" variant="primary" icon="bi-check2" :loading="loading">
        Cambiar contraseña
      </BaseButton>
    </div>
  </form>
</template>
