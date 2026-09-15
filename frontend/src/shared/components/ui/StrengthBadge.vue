<script setup lang="ts">
import { STRENGTH_LABEL } from '@/shared/utils/memory'
import type { MemoryStrength } from 'types/memory'

withDefaults(
  defineProps<{
    strength: MemoryStrength
    /** `chip`: tinted pill with an icon. `dot`: colored square and label, for dense rows. */
    appearance?: 'chip' | 'dot'
  }>(),
  { appearance: 'chip' },
)

const LOOK: Record<MemoryStrength, { icon: string; chip: string; text: string; dot: string }> = {
  building: {
    icon: 'bi-hourglass-split',
    chip: 'bg-on-surface/8 text-on-surface-variant',
    text: 'text-on-surface-variant',
    dot: 'bg-on-surface-variant',
  },
  fragile: {
    icon: 'bi-exclamation-triangle',
    chip: 'bg-danger/14 text-danger',
    text: 'text-danger',
    dot: 'bg-danger',
  },
  growing: {
    icon: 'bi-graph-up-arrow',
    chip: 'bg-telemetry-cyan/14 text-telemetry-cyan',
    text: 'text-telemetry-cyan',
    dot: 'bg-telemetry-cyan',
  },
  solid: {
    icon: 'bi-shield-check',
    chip: 'bg-success/14 text-success',
    text: 'text-success',
    dot: 'bg-success',
  },
}
</script>

<template>
  <span
    v-if="appearance === 'chip'"
    class="inline-flex items-center gap-1.75 whitespace-nowrap rounded-md px-2.5 py-1.25 text-xs font-semibold"
    :class="LOOK[strength].chip"
  >
    <i :class="['bi', LOOK[strength].icon, 'text-[0.6875rem]']" aria-hidden="true" />
    {{ STRENGTH_LABEL[strength] }}
  </span>
  <span
    v-else
    class="inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-semibold"
    :class="LOOK[strength].text"
  >
    <span
      class="h-1.75 w-1.75 shrink-0 rounded-[2px]"
      :class="LOOK[strength].dot"
      aria-hidden="true"
    />
    {{ STRENGTH_LABEL[strength] }}
  </span>
</template>
