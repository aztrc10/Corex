<script setup lang="ts">
import { computed } from 'vue'
import { VisStackedBar, VisXYContainer } from '@unovis/vue'

import { chartColors } from '@/shared/components/charts/palette'

const props = withDefaults(
  defineProps<{
    /** One bar per value, in order. */
    values: number[]
    /** Accessible name announced for the chart. */
    label: string
    /** Draws the last N bars in full color and the rest muted. */
    highlightLast?: number
    height?: number
  }>(),
  { highlightLast: 0, height: 58 },
)

type Row = { value: number; index: number }

const duration = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 0 : 400

// Unovis passes the stack index to `color`, not the datum index, so each row carries its own.
const rows = computed<Row[]>(() => props.values.map((value, index) => ({ value, index })))

// Zero days still get a thin stub so the timeline keeps its rhythm.
const stub = computed(() => Math.max(...props.values, 1) * 0.06)

const x = (row: Row) => row.index
const y = [(row: Row) => (row.value === 0 ? stub.value : row.value)]

function color(row: Row): string {
  if (row.value === 0) return chartColors.track

  return row.index >= props.values.length - props.highlightLast
    ? chartColors.series
    : chartColors.seriesMuted
}
</script>

<template>
  <div role="img" :aria-label="label" class="vis-chart">
    <VisXYContainer
      :data="rows"
      :height="height"
      :duration="duration"
      :margin="{ top: 0, bottom: 0, left: 0, right: 0 }"
    >
      <VisStackedBar :x="x" :y="y" :color="color" :rounded-corners="3" :bar-padding="0.28" />
    </VisXYContainer>
  </div>
</template>
