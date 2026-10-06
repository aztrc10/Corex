<script setup lang="ts">
import { activeTheme, toggleTheme } from '@/shared/services/theme'

/** `lg` is the 36px bordered square used on the auth screens; `md` sits bare on the app header. */
withDefaults(defineProps<{ size?: 'md' | 'lg' }>(), { size: 'md' })
</script>

<template>
  <button
    type="button"
    class="focus-ring inline-flex items-center justify-center text-on-surface-variant transition-colors duration-150 hover:text-on-surface"
    :class="
      size === 'lg'
        ? 'touch-target size-9 rounded-lg border border-hairline bg-canvas hover:border-hairline-hover'
        : 'h-11 w-11 rounded-md hover:bg-on-surface/5 sm:h-8 sm:w-8'
    "
    :aria-label="activeTheme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'"
    @click="toggleTheme"
  >
    <!-- Both icons stay mounted so the swap cross-fades in either direction. -->
    <span class="relative grid place-items-center" aria-hidden="true">
      <i
        data-theme-motion
        class="bi bi-sun absolute transition-[opacity,filter,scale] duration-300 ease-[cubic-bezier(0.2,0,0,1)] motion-reduce:transition-none"
        :class="
          activeTheme === 'dark'
            ? 'scale-100 opacity-100 blur-0'
            : 'scale-[0.25] opacity-0 blur-[4px]'
        "
      />
      <i
        data-theme-motion
        class="bi bi-moon transition-[opacity,filter,scale] duration-300 ease-[cubic-bezier(0.2,0,0,1)] motion-reduce:transition-none"
        :class="
          activeTheme === 'dark'
            ? 'scale-[0.25] opacity-0 blur-[4px]'
            : 'scale-100 opacity-100 blur-0'
        "
      />
    </span>
  </button>
</template>
