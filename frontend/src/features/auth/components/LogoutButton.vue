<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { useAuthStore } from '@/features/auth/stores/authStore'

const router = useRouter()
const store = useAuthStore()

const signingOut = ref(false)

async function signOut() {
  signingOut.value = true
  // The store clears the local session even if the API call fails.
  await store.logout()
  signingOut.value = false
  router.push({ name: 'login' })
}
</script>

<template>
  <BaseButton
    variant="ghost"
    size="sm"
    icon="bi-box-arrow-right"
    icon-position="leading"
    :loading="signingOut"
    @click="signOut"
  >
    Cerrar sesión
  </BaseButton>
</template>
