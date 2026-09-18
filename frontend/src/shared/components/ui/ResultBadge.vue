<script setup lang="ts">
import { RESULT_LABEL } from '@/shared/utils/memory'
import type { ReportResult } from 'types/memory'

withDefaults(
  defineProps<{
    result: ReportResult
    size?: 'sm' | 'md'
    /** `chip`: tinted pill with an icon. `dot`: round tinted icon and colored label, for lists. */
    appearance?: 'chip' | 'dot'
  }>(),
  { size: 'md', appearance: 'chip' },
)

const LOOK: Record<ReportResult, { icon: string; tone: string; text: string }> = {
  easy_solved: {
    icon: 'bi-emoji-smile',
    tone: 'bg-success/14 text-success',
    text: 'text-success',
  },
  solved: {
    icon: 'bi-check-lg',
    tone: 'bg-telemetry-cyan/14 text-telemetry-cyan',
    text: 'text-telemetry-cyan',
  },
  hinted: {
    icon: 'bi-lightbulb',
    tone: 'bg-on-surface/8 text-on-surface-variant',
    text: 'text-on-surface-variant',
  },
  failed: { icon: 'bi-x-lg', tone: 'bg-danger/14 text-danger', text: 'text-danger' },
}
</script>

<template>
  <span
    v-if="appearance === 'dot'"
    class="inline-flex items-center gap-2 text-[0.71875rem] font-semibold whitespace-nowrap"
    :class="LOOK[result].text"
  >
    <span
      class="inline-flex h-5 w-5 flex-none items-center justify-center rounded-full"
      :class="LOOK[result].tone"
    >
      <i :class="['bi', LOOK[result].icon, 'text-[0.5625rem]']" aria-hidden="true" />
    </span>
    {{ RESULT_LABEL[result] }}
  </span>
  <span
    v-else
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
