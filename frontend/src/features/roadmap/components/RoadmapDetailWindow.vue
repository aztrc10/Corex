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
    class="absolute z-30 flex max-h-[calc(100%-1.75rem)] flex-col gap-3.25 overflow-y-auto rounded-[0.625rem] border border-hairline bg-surface/85 p-3.75 shadow-[0_14px_40px_rgba(11,28,48,0.16)] backdrop-blur-xl"
    :style="{
      top: `${PANEL_INSET}px`,
      right: `${PANEL_INSET}px`,
      width: `${PANEL_W}px`,
      maxWidth: `calc(100% - ${PANEL_INSET * 2}px)`,
    }"
  >
    <div class="flex items-start gap-2.25">
      <h2 class="min-w-0 flex-1 text-[0.9375rem] font-bold tracking-tight">{{ title }}</h2>
      <button
        type="button"
        aria-label="Cerrar detalle"
        class="focus-ring inline-flex h-6.5 w-6.5 shrink-0 cursor-pointer items-center justify-center rounded-md border border-hairline bg-surface text-on-surface-variant transition-colors duration-200 ease-out hover:text-on-surface"
        @click="emit('close')"
      >
        <i class="bi bi-x-lg text-[0.5625rem]" aria-hidden="true" />
      </button>
    </div>

    <slot />
  </aside>
</template>
