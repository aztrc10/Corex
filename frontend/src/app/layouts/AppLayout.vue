<script setup lang="ts">
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue'
</script>

<template>
  <div class="min-h-screen bg-app-bg text-app-fg">
    <header class="border-b border-app-border bg-app-surface">
      <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-3">
        <span class="flex items-center gap-2 text-lg font-bold tracking-tight">
          <img src="/media/logo.png" alt="Corex" class="h-10 w-10 rounded-md" />
          Corex
        </span>
        <ThemeToggle />
      </div>
    </header>
    <main class="mx-auto max-w-5xl px-6 py-8">
      <RouterView />
    </main>
  </div>
</template>
