<script setup lang="ts">
import { computed } from 'vue'

import BaseLineChart from '@/shared/components/charts/BaseLineChart.vue'
import { valueAt } from '@/shared/components/charts/series'
import type { ChartMarker, ChartTick } from '@/shared/components/charts/types'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import { DESIRED_RETENTION } from '@/shared/utils/memory'
import { curvePoints } from '@/features/patterns/utils/progress'
import type { PatternState, RetentionCurve } from 'types/memory'

const props = withDefaults(
  defineProps<{
    title: string
    /** Shown next to the title only while there is a curve to describe. */
    caption: string
    curve: RetentionCurve | null
    state: PatternState | null
    patternName: string
    now: Date
    /** One sentence under the chart; omitted when empty. */
    summary?: string
    /** `projection` zooms into the top of the curve and tints the overdue stretch. */
    variant?: 'curve' | 'projection'
  }>(),
  { summary: '', variant: 'curve' },
)

const points = computed(() => curvePoints(props.curve))

const range = computed(() => {
  const list = points.value
  if (list.length < 2) return null

  return { start: list[0]!.x, end: list[list.length - 1]!.x }
})

const nowX = computed(() => {
  const at = props.now.getTime()
  const bounds = range.value

  return bounds && at >= bounds.start && at <= bounds.end ? at : null
})

const dueX = computed(() => {
  const due = parseApiDate(props.state?.next_review_due)?.getTime()
  const bounds = range.value

  return due !== undefined && bounds && due >= bounds.start && due <= bounds.end ? due : null
})

const target = computed(() => props.curve?.desired_retention ?? DESIRED_RETENTION)

const yDomain = computed<[number, number]>(() => {
  if (props.variant === 'curve') return [0, 1]

  const lowest = Math.min(...points.value.map((point) => point.y))

  return [Math.min(0.7, Math.floor(lowest * 10) / 10), 1]
})

const markers = computed<ChartMarker[]>(() => {
  const list: ChartMarker[] = []
  if (nowX.value !== null) {
    list.push({ x: nowX.value, y: valueAt(points.value, nowX.value), tone: 'current' })
  }
  if (dueX.value !== null) {
    list.push({
      x: dueX.value,
      y: valueAt(points.value, dueX.value),
      tone: 'target',
      label: props.variant === 'projection' ? 'Vence' : 'Próximo repaso',
    })
  }

  return list
})

// Listed by priority: the chart drops any tick too close to one listed earlier.
const ticks = computed<ChartTick[]>(() => {
  const bounds = range.value
  if (!bounds) return []

  const list: ChartTick[] = []
  if (nowX.value !== null) {
    list.push({
      value: nowX.value,
      label: props.variant === 'projection' ? `Hoy · ${formatDayMonth(props.now)}` : 'Hoy',
    })
  }
  const start = formatDayMonth(new Date(bounds.start))
  list.push({
    value: bounds.start,
    label: props.variant === 'curve' ? `${start} · último repaso` : start,
  })
  list.push({ value: bounds.end, label: formatDayMonth(new Date(bounds.end)) })

  return list
})

const label = computed(() => {
  const parts = [`${props.title} de ${props.patternName}`]
  if (nowX.value !== null) parts.push(`hoy está en ${percent(valueAt(points.value, nowX.value))}`)
  if (dueX.value !== null) {
    parts.push(`el próximo repaso la sitúa en ${percent(valueAt(points.value, dueX.value))}`)
  }
  const last = points.value[points.value.length - 1]
  if (last) parts.push(`y sin repasar bajaría a ${percent(last.y)}`)

  return parts.join(', ') + '.'
})
</script>

<template>
  <section class="overflow-hidden rounded-lg border border-hairline bg-surface">
    <header class="flex flex-wrap items-baseline justify-between gap-3 px-4 pt-4">
      <h2 class="flex items-center gap-2 text-sm font-semibold">
        {{ title }}
        <!-- Room for a marker such as the tour's "Ejemplo"; empty by default. -->
        <slot name="badge" />
      </h2>
      <span v-if="range" class="text-xs text-on-surface-variant">{{ caption }}</span>
    </header>
    <div class="px-4 pt-3 pb-4">
      <p
        v-if="points.length < 2"
        class="flex h-24 items-center justify-center rounded-md border border-dashed border-hairline-hover px-4 text-center text-xs text-on-surface-variant"
      >
        Sin datos suficientes para dibujar la curva
      </p>
      <template v-else>
        <BaseLineChart
          :points="points"
          :label="label"
          :y-domain="yDomain"
          :threshold="{ value: target, label: `objetivo ${percent(target)}` }"
          :split-at="nowX"
          :guide-at="nowX"
          :markers="markers"
          :x-ticks="ticks"
          :shade-from="variant === 'projection' ? dueX : null"
          :height="190"
        />
        <p v-if="summary" class="mt-1 text-xs leading-normal text-pretty text-on-surface-variant">
          {{ summary }}
        </p>
      </template>
    </div>
  </section>
</template>
