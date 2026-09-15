<script setup lang="ts">
import { STATE_LABEL } from '@/shared/utils/memory'
import type { PatternStateName } from 'types/memory'

defineProps<{ state: PatternStateName }>()

const ICON: Record<PatternStateName, string> = {
  learning: 'bi-arrow-repeat',
  review: 'bi-arrow-repeat',
  relearning: 'bi-arrow-counterclockwise',
}
</script>

<template>
  <span
    class="inline-flex items-center gap-1.75 whitespace-nowrap rounded-md border border-hairline px-2.5 py-1.25 text-xs text-on-surface-variant"
  >
    <i :class="['bi', ICON[state], 'text-[0.6875rem]']" aria-hidden="true" />
    {{ STATE_LABEL[state] }}
  </span>
</template>
