<script setup lang="ts">
import { computed } from 'vue'

import { RESULT_LABEL, RESULT_TONE } from '@/shared/utils/memory'
import { TONE_TEXT, TONE_TINT } from '@/shared/utils/tone'
import type { ReportResult } from 'types/memory'

const props = withDefaults(
  defineProps<{
    result: ReportResult
    size?: 'sm' | 'md'
    /** `chip`: tinted pill with an icon. `dot`: round tinted icon and colored label, for lists. */
    appearance?: 'chip' | 'dot'
  }>(),
  { size: 'md', appearance: 'chip' },
)

const ICON: Record<ReportResult, string> = {
  easy_solved: 'bi-emoji-smile',
  solved: 'bi-check-lg',
  hinted: 'bi-lightbulb',
  failed: 'bi-x-lg',
}

const tone = computed(() => RESULT_TONE[props.result])
</script>

<template>
  <span
    v-if="appearance === 'dot'"
    class="inline-flex items-center gap-2 text-[0.71875rem] font-semibold whitespace-nowrap"
    :class="TONE_TEXT[tone]"
  >
    <span
      class="inline-flex h-5 w-5 flex-none items-center justify-center rounded-full"
      :class="[TONE_TINT[tone], TONE_TEXT[tone]]"
    >
      <i :class="['bi', ICON[result], 'text-[0.5625rem]']" aria-hidden="true" />
    </span>
    {{ RESULT_LABEL[result] }}
  </span>
  <span
    v-else
    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md font-semibold"
    :class="[
      TONE_TINT[tone],
      TONE_TEXT[tone],
      size === 'sm' ? 'px-2 py-0.75 text-[0.71875rem]' : 'px-2.5 py-1.5 text-xs',
    ]"
  >
    <i :class="['bi', ICON[result], 'text-[0.6875rem]']" aria-hidden="true" />
    {{ RESULT_LABEL[result] }}
  </span>
</template>
