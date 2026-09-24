<script setup lang="ts">
import { computed } from 'vue'

import { TONE_FILL } from '@/shared/utils/tone'
import { ROADMAP_STRENGTH_TONE } from '@/features/roadmap/utils/tone'
import type { MemoryStrength } from 'types/memory'

const props = withDefaults(
  defineProps<{
    /** Null means the caller has never practiced the pattern: a dashed outline, not a color. */
    strength: MemoryStrength | null
    size?: 'sm' | 'md' | 'lg'
  }>(),
  { size: 'md' },
)

const SIZE = { sm: 'h-1.5 w-1.5', md: 'h-1.75 w-1.75', lg: 'h-2 w-2' }

const appearance = computed(() =>
  props.strength === null
    ? 'border border-dashed border-hairline-hover'
    : TONE_FILL[ROADMAP_STRENGTH_TONE[props.strength]],
)
</script>

<template>
  <span class="shrink-0 rounded-full" :class="[SIZE[size], appearance]" aria-hidden="true" />
</template>
