<script setup lang="ts">
import { ref } from 'vue'
import { getEffectiveTheme, toggleTheme } from '@/shared/services/theme'

const theme = ref(getEffectiveTheme())

function onToggle() {
  theme.value = toggleTheme()
}
</script>

<template>
  <button
    type="button"
    class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-hairline bg-surface text-on-surface-variant transition hover:border-hairline-hover hover:text-on-surface"
    :aria-label="theme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'"
    @click="onToggle"
  >
    <i :class="['bi', theme === 'dark' ? 'bi-sun' : 'bi-moon-stars']" />
  </button>
</template>
