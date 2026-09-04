<script setup lang="ts">
import { useRoute } from 'vue-router'
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue'

const route = useRoute()
</script>

<template>
  <div class="flex min-h-screen flex-col bg-canvas text-on-surface">
    <!-- Header -->
    <header class="sticky top-0 z-50 border-b border-hairline bg-canvas/80 backdrop-blur-xl">
      <div class="flex h-16 w-full items-center justify-between px-6 md:px-10">
        <RouterLink :to="{ name: 'home' }" class="flex items-center gap-3">
          <span class="flex h-8 w-8 items-center justify-center rounded-md bg-primary/15 text-primary">
            <i class="bi bi-activity" />
          </span>
          <span class="flex flex-col leading-none">
            <span class="text-base font-semibold tracking-tight text-on-surface">Corex</span>
            <span class="field-label mt-1">Retention intelligence for engineers</span>
          </span>
        </RouterLink>
        <nav class="flex items-center gap-2">
          <RouterLink
            v-for="link in [
              { name: 'login', label: 'Iniciar sesión' },
              { name: 'register', label: 'Crear cuenta' },
            ]"
            :key="link.name"
            :to="{ name: link.name }"
            class="rounded-md px-3.5 py-1 text-xs font-medium transition-colors"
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
    <main class="relative flex flex-1 items-center justify-center overflow-hidden px-6 py-12 md:px-10">
      <!-- Atmospheric glows (dark only) -->
      <div
        class="pointer-events-none absolute left-1/4 top-1/4 hidden h-96 w-96 rounded-full bg-primary/5 blur-3xl dark:block"
      />
      <div
        class="pointer-events-none absolute bottom-1/4 right-1/4 hidden h-96 w-96 rounded-full bg-telemetry-coral/5 blur-3xl dark:block"
      />
      <div class="relative z-10 mx-auto w-full max-w-6xl">
        <RouterView />
      </div>
    </main>

    <!-- Footer -->
    <footer class="w-full border-t border-hairline bg-canvas/90 py-3">
      <div class="flex w-full items-center justify-end px-6 text-[10px] text-on-surface-variant md:px-10">
        <span>© 2026 Corex</span>
      </div>
    </footer>
  </div>
</template>
