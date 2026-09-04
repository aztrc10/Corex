<script setup lang="ts">
import { activeTheme, toggleTheme } from '@/shared/services/theme'
</script>

<template>
  <button
    type="button"
    class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-hairline bg-surface text-on-surface-variant transition hover:border-hairline-hover hover:text-on-surface"
    :aria-label="activeTheme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'"
    @click="toggleTheme"
  >
    <i :class="['bi', activeTheme === 'dark' ? 'bi-sun' : 'bi-moon-stars']" />
  </button>
</template>
