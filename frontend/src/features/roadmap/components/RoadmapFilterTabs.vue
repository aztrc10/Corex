<script setup lang="ts">
import { TONE_FILL } from '@/shared/utils/tone'
import RoadmapDot from '@/features/roadmap/components/RoadmapDot.vue'
import type { RoadmapFilter, RoadmapFilterKey } from '@/features/roadmap/utils/filters'

withDefaults(
  defineProps<{
    filters: RoadmapFilter[]
    modelValue: RoadmapFilterKey
    counts: Record<RoadmapFilterKey, number>
    /** `chips` is the board's pill row; `tabs` is the phone's underlined strip. */
    appearance?: 'chips' | 'tabs'
  }>(),
  { appearance: 'chips' },
)

defineEmits<{ 'update:modelValue': [value: RoadmapFilterKey] }>()
</script>

<template>
  <div
    role="group"
    aria-label="Filtrar patrones"
    class="flex items-center"
    :class="
      appearance === 'chips'
        ? 'flex-wrap gap-2'
        : 'no-scrollbar gap-5 overflow-x-auto border-b border-hairline'
    "
  >
    <button
      v-for="filter in filters"
      :key="filter.key"
      type="button"
      :aria-pressed="modelValue === filter.key"
      class="focus-ring inline-flex shrink-0 items-center whitespace-nowrap transition-[color,background-color,border-color] duration-200 ease-out"
      :class="[
        appearance === 'chips'
          ? 'gap-1.75 rounded-full border px-3 py-1.5 text-[0.6875rem] font-medium'
          : 'min-h-11 gap-1.5 border-b-2 px-0.5 pt-1 pb-2.25 text-[0.8125rem]',
        modelValue === filter.key
          ? appearance === 'chips'
            ? 'border-primary bg-primary/10 text-primary'
            : 'border-primary font-semibold text-on-surface'
          : appearance === 'chips'
            ? 'border-hairline bg-surface text-on-surface-variant hover:border-hairline-hover hover:text-on-surface'
            : 'border-transparent font-medium text-on-surface-variant',
      ]"
      @click="$emit('update:modelValue', filter.key)"
    >
      <!-- The phone's strip drops the dots: an underline already marks the active tab, and four
           more colored dots on a 393px row would be decoration competing with the rows below. -->
      <template v-if="appearance === 'chips' && filter.dot !== 'hidden'">
        <RoadmapDot v-if="filter.dot === 'dashed'" :strength="null" size="sm" />
        <span v-else class="h-1.5 w-1.5 shrink-0 rounded-full" :class="TONE_FILL[filter.dot]" />
      </template>
      {{ filter.label }}
      <span class="tabular font-mono text-[0.625rem] opacity-70">{{ counts[filter.key] }}</span>
    </button>
  </div>
</template>
