<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue'
import { useAuthStore } from '@/features/auth/stores/authStore'

// A single task with nothing to wander off to: the brand, the theme and a way out, no navigation.
// The welcome tour lives in AppLayout, so it waits until this task is done.
const router = useRouter()
const auth = useAuthStore()
const signingOut = ref(false)

async function signOut() {
  signingOut.value = true
  await auth.logout()
  signingOut.value = false
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="relative isolate min-h-dvh overflow-x-clip bg-canvas text-on-surface">
    <div
      class="app-atmosphere pointer-events-none absolute inset-x-0 top-0 -z-10 h-[40rem]"
      aria-hidden="true"
    />
    <header class="border-b border-hairline bg-surface/80 pt-[env(safe-area-inset-top)] backdrop-blur-md">
      <div class="mx-auto flex max-w-[45rem] items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <span class="flex min-h-11 items-center gap-3 text-base font-bold tracking-tight sm:min-h-0">
          <img src="/media/logo.png" alt="" class="h-8 w-8 rounded-md" />
          Corex
        </span>
        <div class="flex items-center gap-3">
          <ThemeToggle />
          <BaseButton variant="ghost" size="sm" :loading="signingOut" @click="signOut">
            Cerrar sesión
          </BaseButton>
        </div>
      </div>
    </header>
    <main class="mx-auto max-w-[45rem] px-4 py-8 sm:px-6">
      <RouterView />
    </main>
  </div>
</template>
