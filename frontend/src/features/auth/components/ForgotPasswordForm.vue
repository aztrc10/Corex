<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import { normalizeEmail } from '@/features/auth/utils/email'
import { extractValidationErrors } from '@/shared/utils/http'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import AuthBackLink from '@/features/auth/components/AuthBackLink.vue'
import AuthScreenHeader from '@/features/auth/components/AuthScreenHeader.vue'

const router = useRouter()
const store = useAuthStore()
const email = ref('')
const fieldErrors = ref<Record<string, string[]>>({})

onMounted(() => store.clearError())

async function requestLink() {
  if (store.mailLoading) return
  fieldErrors.value = {}
  try {
    const message = await store.forgotPassword(email.value)
    await router.push({ name: 'forgot-password-sent', state: { email: email.value, message } })
  } catch (error) {
    fieldErrors.value = extractValidationErrors(error)
  }
}
</script>

<template>
  <div class="flex flex-col gap-7">
    <AuthScreenHeader title="Recuperar contraseña" icon="bi-key">
      Escribe tu correo y te enviaremos un enlace para crear una contraseña nueva.
    </AuthScreenHeader>

    <AlertMessage v-if="store.mailError" :message="store.mailError" variant="danger" />

    <form class="flex flex-col gap-6" @submit.prevent="requestLink">
      <BaseInput
        id="forgot-email"
        v-model="email"
        size="lg"
        name="email"
        type="email"
        label="Correo electrónico"
        placeholder="nombre@empresa.io"
        autocomplete="email"
        maxlength="150"
        :disabled="store.mailLoading"
        :error="fieldErrors.email?.[0]"
        required
        @update:model-value="fieldErrors = {}"
        @blur="email = normalizeEmail(email)"
      />
      <BaseButton
        type="submit"
        size="lg"
        icon="bi-envelope"
        icon-position="leading"
        block
        :loading="store.mailLoading"
        >Enviar enlace</BaseButton
      >
    </form>

    <AuthBackLink />
  </div>
</template>
