<script setup lang="ts">
import { computed } from 'vue'
import { VisStackedBar, VisXYContainer } from '@unovis/vue'

import { chartColors } from '@/shared/components/charts/palette'
import type { DistributionSegment } from '@/shared/components/charts/types'

const props = withDefaults(
  defineProps<{
    segments: DistributionSegment[]
    /** Accessible name announced for the chart. */
    label: string
    /** Legend layout. */
    columns?: 1 | 2
    /** Spreads the legend over the available height, for a card stretched by its neighbour. */
    fill?: boolean
  }>(),
  { columns: 2, fill: false },
)

type Row = { values: number[] }

const duration = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 0 : 400

const total = computed(() => props.segments.reduce((sum, segment) => sum + segment.value, 0))

// Empty segments stay in the legend but not in the bar, so they draw no extra gap.
const drawn = computed(() => props.segments.filter((segment) => segment.value > 0))

// A single horizontal row: one stacked bar whose stacks are the non-empty segments.
const data = computed<Row[]>(() => [{ values: drawn.value.map((segment) => segment.value) }])
const x = () => 0
const y = computed(() => drawn.value.map((_, index) => (row: Row) => row.values[index] ?? 0))

function color(_: Row, index: number): string {
  return drawn.value[index]?.color ?? chartColors.track
}
</script>

<template>
  <div class="flex flex-col gap-3.5" :class="fill ? 'h-full' : ''">
    <div
      role="img"
      :aria-label="label"
      class="vis-chart vis-chart-segmented h-2.5 overflow-hidden rounded-[3px] bg-on-surface/10"
    >
      <VisXYContainer
        v-if="total > 0"
        :data="data"
        :height="10"
        :duration="duration"
        :margin="{ top: 0, bottom: 0, left: 0, right: 0 }"
        :y-domain="[0, total]"
      >
        <VisStackedBar
          :x="x"
          :y="y"
          :color="color"
          orientation="horizontal"
          :bar-padding="0"
          :rounded-corners="false"
        />
      </VisXYContainer>
    </div>

    <ul
      class="grid gap-x-4.5 gap-y-2.5"
      :class="[columns === 2 ? 'grid-cols-2' : 'grid-cols-1', fill ? 'flex-1 content-between' : '']"
    >
      <li v-for="segment in segments" :key="segment.key" class="flex items-center gap-2 text-xs">
        <span class="h-2 w-2 shrink-0 rounded-xs" :style="{ background: segment.color }" />
        <span class="text-on-surface-variant">{{ segment.label }}</span>
        <span class="tabular ml-auto font-mono font-bold">{{ segment.value }}</span>
      </li>
    </ul>
  </div>
</template>
