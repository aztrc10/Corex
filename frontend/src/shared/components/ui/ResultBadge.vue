<script setup lang="ts">
import { RESULT_LABEL } from '@/shared/utils/memory'
import type { ReportResult } from 'types/memory'

withDefaults(defineProps<{ result: ReportResult; size?: 'sm' | 'md' }>(), { size: 'md' })

const LOOK: Record<ReportResult, { icon: string; tone: string }> = {
  easy_solved: { icon: 'bi-emoji-smile', tone: 'bg-success/14 text-success' },
  solved: { icon: 'bi-check-lg', tone: 'bg-telemetry-cyan/14 text-telemetry-cyan' },
  hinted: { icon: 'bi-lightbulb', tone: 'bg-on-surface/8 text-on-surface-variant' },
  failed: { icon: 'bi-x-lg', tone: 'bg-danger/14 text-danger' },
}
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md font-semibold"
    :class="[
      LOOK[result].tone,
      size === 'sm' ? 'px-2 py-0.75 text-[0.71875rem]' : 'px-2.5 py-1.5 text-xs',
    ]"
  >
    <i :class="['bi', LOOK[result].icon, 'text-[0.6875rem]']" aria-hidden="true" />
    {{ RESULT_LABEL[result] }}
  </span>
</template>
