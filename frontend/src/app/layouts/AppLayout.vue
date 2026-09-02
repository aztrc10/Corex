<script setup lang="ts">
import { toggleTheme } from '@/shared/services/theme'
</script>

<template>
  <div class="min-h-screen bg-app-bg text-app-fg">
    <header class="border-b border-app-border bg-app-surface">
      <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-3">
        <span class="text-lg font-bold tracking-tight">Corex</span>
        <button
          class="rounded-lg border border-app-border px-2 py-1 text-app-muted transition hover:text-app-fg"
          aria-label="Toggle theme"
          @click="toggleTheme"
        >
          <i class="bi bi-circle-half" />
        </button>
      </div>
    </header>
    <main class="mx-auto max-w-5xl px-6 py-8">
      <RouterView />
    </main>
  </div>
</template>
