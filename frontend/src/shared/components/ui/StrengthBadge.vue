<script setup lang="ts">
import { computed } from 'vue'

import { STRENGTH_LABEL, STRENGTH_TONE } from '@/shared/utils/memory'
import { TONE_FILL, TONE_TEXT, TONE_TINT } from '@/shared/utils/tone'
import type { MemoryStrength } from 'types/memory'

const props = withDefaults(
  defineProps<{
    strength: MemoryStrength
    /** `chip`: tinted pill with an icon. `dot`: colored square and label, for dense rows. */
    appearance?: 'chip' | 'dot'
  }>(),
  { appearance: 'chip' },
)

const ICON: Record<MemoryStrength, string> = {
  building: 'bi-hourglass-split',
  fragile: 'bi-exclamation-triangle',
  growing: 'bi-graph-up-arrow',
  solid: 'bi-shield-check',
}

const tone = computed(() => STRENGTH_TONE[props.strength])
</script>

<template>
  <span
    v-if="appearance === 'chip'"
    class="inline-flex items-center gap-1.75 whitespace-nowrap rounded-md px-2.5 py-1.25 text-xs font-semibold"
    :class="[TONE_TINT[tone], TONE_TEXT[tone]]"
  >
    <i :class="['bi', ICON[strength], 'text-[0.6875rem]']" aria-hidden="true" />
    {{ STRENGTH_LABEL[strength] }}
  </span>
  <span
    v-else
    class="inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-semibold"
    :class="TONE_TEXT[tone]"
  >
    <span
      class="h-1.75 w-1.75 shrink-0 rounded-[2px]"
      :class="TONE_FILL[tone]"
      aria-hidden="true"
    />
    {{ STRENGTH_LABEL[strength] }}
  </span>
</template>
