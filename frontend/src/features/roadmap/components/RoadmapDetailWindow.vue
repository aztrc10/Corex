<script setup lang="ts">
import { PANEL_INSET, PANEL_W } from '@/features/roadmap/utils/board'

// The window never moves: the board scrolls the selected column out from under it instead, which
// is what `PANEL_RESERVE` buys. Both sides read the same constants, so the strip the board keeps
// clear and the strip this actually covers cannot drift apart.
defineProps<{ title: string }>()
const emit = defineEmits<{ close: [] }>()
</script>

<template>
  <aside
    aria-label="Detalle del patrón"
    class="absolute z-30 flex max-h-[min(calc(100%-1.75rem),calc(100dvh-7rem))] flex-col gap-3 overflow-y-auto rounded-lg border border-hairline bg-surface/85 p-4 shadow-[0_14px_40px_rgba(11,28,48,0.16)] backdrop-blur-xl"
    :style="{
      top: `${PANEL_INSET}px`,
      right: `${PANEL_INSET}px`,
      width: `${PANEL_W}px`,
      maxWidth: `calc(100% - ${PANEL_INSET * 2}px)`,
    }"
  >
    <div class="flex items-start gap-2">
      <h2 class="min-w-0 flex-1 text-base font-bold tracking-tight">{{ title }}</h2>
      <button
        type="button"
        aria-label="Cerrar detalle"
        class="focus-ring touch-target inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border border-hairline bg-surface text-on-surface-variant transition-colors duration-200 ease-out hover:text-on-surface"
        @click="emit('close')"
      >
        <i class="bi bi-x-lg text-micro" aria-hidden="true" />
      </button>
    </div>

    <slot />
  </aside>
</template>
