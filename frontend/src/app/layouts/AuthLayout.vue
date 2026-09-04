<script setup lang="ts">
import { useRoute } from 'vue-router'
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue'
import AuthBackground from '@/app/layouts/AuthBackground.vue'

const route = useRoute()
</script>

<template>
  <div class="relative flex min-h-screen flex-col text-on-surface">
    <AuthBackground />

    <!-- Header -->
    <header class="sticky top-0 z-50 border-b border-hairline bg-canvas/80 backdrop-blur-xl">
      <div class="flex h-16 w-full items-center justify-between px-4 sm:px-6 md:px-10">
        <RouterLink :to="{ name: 'home' }" class="flex shrink-0 items-center gap-2 sm:gap-3">
          <span class="flex h-8 w-8 items-center justify-center rounded-md bg-primary/15 text-primary">
            <i class="bi bi-activity" />
          </span>
          <span class="flex flex-col leading-none">
            <span class="text-base font-semibold tracking-tight text-on-surface">Corex</span>
            <span class="field-label mt-1 hidden sm:block">Retention intelligence for engineers</span>
          </span>
        </RouterLink>
        <nav class="flex shrink-0 items-center gap-1.5 sm:gap-2">
          <RouterLink
            v-for="link in [
              { name: 'login', label: 'Iniciar sesión' },
              { name: 'register', label: 'Crear cuenta' },
            ]"
            :key="link.name"
            :to="{ name: link.name }"
            class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors sm:px-3.5"
            :class="
              route.name === link.name
                ? 'bg-primary text-on-primary shadow-[0_1px_2px_rgba(0,102,254,0.2)] dark:shadow-[0_0_15px_rgba(0,102,254,0.4)]'
                : 'text-on-surface-variant hover:text-on-surface'
            "
          >
            {{ link.label }}
          </RouterLink>
          <ThemeToggle />
        </nav>
      </div>
    </header>

    <!-- Main -->
    <main class="relative z-10 flex flex-1 items-center justify-center px-4 py-8 sm:py-12 md:px-10">
      <div class="mx-auto w-full max-w-6xl">
        <RouterView />
      </div>
    </main>

    <!-- Footer -->
    <footer class="relative z-10 w-full border-t border-hairline bg-canvas/90 py-3">
      <div class="flex w-full items-center justify-end px-6 text-[10px] text-on-surface-variant md:px-10">
        <span>© 2026 Corex</span>
      </div>
    </footer>
  </div>
</template>
