<script setup lang="ts">
import { activeTheme, toggleTheme } from '@/shared/services/theme'
</script>

<template>
  <button
    type="button"
    class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-hairline bg-surface text-on-surface-variant transition hover:border-hairline-hover hover:text-on-surface sm:h-8 sm:w-8"
    :aria-label="activeTheme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'"
    @click="toggleTheme"
  >
    <i :class="['bi', activeTheme === 'dark' ? 'bi-sun' : 'bi-moon-stars']" />
  </button>
</template>
