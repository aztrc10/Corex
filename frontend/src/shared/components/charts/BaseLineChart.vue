<script setup lang="ts">
import { computed } from 'vue'
import { VisArea, VisAxis, VisLine, VisPlotline, VisScatter, VisXYContainer } from '@unovis/vue'

import { chartColors } from '@/shared/components/charts/palette'
import { percentTicks, valueAt } from '@/shared/components/charts/series'
import type {
  ChartMarker,
  ChartPoint,
  ChartThreshold,
  ChartTick,
} from '@/shared/components/charts/types'
import { uid } from '@/shared/utils/uid'

const props = withDefaults(
  defineProps<{
    points: ChartPoint[]
    /** Accessible name announced for the chart. */
    label: string
    yDomain?: [number, number]
    /** Horizontal reference line, e.g. a review threshold. */
    threshold?: ChartThreshold | null
    /** Points after this `x` are a projection and are drawn dashed. */
    splitAt?: number | null
    markers?: ChartMarker[]
    /** Ticks in priority order: a tick too close to an earlier one is dropped. */
    xTicks?: ChartTick[]
    /** Vertical guide line, e.g. "today". */
    guideAt?: number | null
    /** Tints the plot from this `x` to the end, e.g. the time a review is overdue. */
    shadeFrom?: number | null
    yTickFormat?: (value: number) => string
    height?: number
  }>(),
  {
    yDomain: undefined,
    threshold: null,
    splitAt: null,
    markers: () => [],
    xTicks: () => [],
    guideAt: null,
    shadeFrom: null,
    yTickFormat: (value: number) => `${Math.round(value * 100)}%`,
    height: 170,
  },
)

/** Minimum distance between two x labels, as a share of the chart width. */
const MIN_TICK_GAP = 0.18
const ALIGN_LEFT_BEFORE = 0.12
const ALIGN_RIGHT_AFTER = 0.75

const MARKER_STYLE: Record<
  ChartMarker['tone'],
  { size: number; color: string; strokeColor: string; strokeWidth: number }
> = {
  start: { size: 7, color: chartColors.startMarker, strokeColor: 'transparent', strokeWidth: 0 },
  current: { size: 9, color: chartColors.series, strokeColor: chartColors.surface, strokeWidth: 2 },
  target: {
    size: 9,
    color: chartColors.surface,
    strokeColor: chartColors.series,
    strokeWidth: 2.5,
  },
}

// The area under the curve is light falling off the line, not a solid block: a wash of the series
// color that fades out toward the bottom. Unovis paints a plain fill, so the gradient lives in a
// tiny SVG of our own and the area points at it by id.
const fadeId = uid('curve-fade')

/** Round ticks that match the zoomed range; without a domain Unovis picks its own. */
const yTicks = computed(() => (props.yDomain ? percentTicks(props.yDomain) : undefined))

const duration = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 0 : 600

// A synthetic point exactly at the split keeps the solid and dashed segments joined.
const data = computed<ChartPoint[]>(() => {
  const split = props.splitAt
  const sorted = [...props.points].sort((a, b) => a.x - b.x)
  if (split === null || sorted.length < 2) return sorted

  const after = sorted.findIndex((point) => point.x >= split)
  if (after <= 0 || sorted[after]!.x === split) return sorted

  return [
    ...sorted.slice(0, after),
    { x: split, y: valueAt(sorted, split) },
    ...sorted.slice(after),
  ]
})

const xDomain = computed<[number, number] | undefined>(() => {
  const points = data.value
  if (points.length < 2) return undefined

  return [points[0]!.x, points[points.length - 1]!.x]
})

function position(value: number): number {
  const domain = xDomain.value
  if (!domain || domain[1] === domain[0]) return 0

  return (value - domain[0]) / (domain[1] - domain[0])
}

// A flat band at the top of the visible range, filled down to its bottom.
const shade = computed<ChartPoint[]>(() => {
  const domain = xDomain.value
  const from = props.shadeFrom
  if (!domain || from === null || from >= domain[1]) return []

  const top = props.yDomain?.[1] ?? 1

  return [
    { x: Math.max(from, domain[0]), y: top },
    { x: domain[1], y: top },
  ]
})
const shadeBaseline = () => props.yDomain?.[0] ?? 0

const x = (point: ChartPoint) => point.x
const y = (point: ChartPoint) => point.y

const lineY = computed(() => {
  const split = props.splitAt
  if (split === null) return [y]

  return [
    (point: ChartPoint) => (point.x <= split ? point.y : undefined),
    (point: ChartPoint) => (point.x >= split ? point.y : undefined),
  ]
})

const lineColor = (_: ChartPoint[], index: number) =>
  index === 1 ? chartColors.projection : chartColors.series
const lineDash = (_: ChartPoint[], index: number) => (index === 1 ? [5, 5] : [])

const visibleTicks = computed<ChartTick[]>(() => {
  const accepted: ChartTick[] = []
  for (const tick of props.xTicks) {
    const at = position(tick.value)
    if (at < 0 || at > 1) continue
    if (accepted.every((other) => Math.abs(position(other.value) - at) >= MIN_TICK_GAP)) {
      accepted.push(tick)
    }
  }

  return accepted.sort((a, b) => a.value - b.value)
})

const tickLabels = computed(
  () => new Map(visibleTicks.value.map((tick) => [tick.value, tick.label])),
)

const tickValues = computed(() => visibleTicks.value.map((tick) => tick.value))

function xTickFormat(value: number | Date): string {
  return tickLabels.value.get(Number(value)) ?? ''
}

function xTickAlign(value: number | Date): 'left' | 'center' | 'right' {
  const at = position(Number(value))
  if (at < ALIGN_LEFT_BEFORE) return 'left'

  return at > ALIGN_RIGHT_AFTER ? 'right' : 'center'
}

function yTickFormatter(value: number | Date): string {
  return props.yTickFormat(Number(value))
}

const markerX = (marker: ChartMarker) => marker.x
const markerY = (marker: ChartMarker) => marker.y
const markerSize = (marker: ChartMarker) => MARKER_STYLE[marker.tone].size
const markerColor = (marker: ChartMarker) => MARKER_STYLE[marker.tone].color
const markerStroke = (marker: ChartMarker) => MARKER_STYLE[marker.tone].strokeColor
const markerStrokeWidth = (marker: ChartMarker) => MARKER_STYLE[marker.tone].strokeWidth
const markerLabel = (marker: ChartMarker) => marker.label ?? ''
const markerLabelColor = (marker: ChartMarker) =>
  marker.tone === 'target' ? chartColors.series : chartColors.muted
</script>

<template>
  <div role="img" :aria-label="label" class="vis-chart vis-chart-curve chart-reveal">
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
      <defs>
        <linearGradient :id="fadeId" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" :style="{ stopColor: chartColors.series, stopOpacity: 0.24 }" />
          <stop offset="100%" :style="{ stopColor: chartColors.series, stopOpacity: 0 }" />
        </linearGradient>
      </defs>
    </svg>
    <!-- No container data: Unovis would copy it into every component, markers included. -->
    <VisXYContainer
      :height="height"
      :duration="duration"
      :x-domain="xDomain"
      :y-domain="yDomain"
      :margin="{ top: 8, right: 8, bottom: 0, left: 0 }"
    >
      <VisArea
        v-if="shade.length > 0"
        :data="shade"
        :x="x"
        :y="y"
        :baseline="shadeBaseline"
        :color="chartColors.overdue"
        :opacity="1"
      />
      <VisArea :data="data" :x="x" :y="y" :color="`url(#${fadeId})`" />
      <VisLine
        :data="data"
        :x="x"
        :y="lineY"
        :color="lineColor"
        :line-width="2"
        :line-dash-array="lineDash"
        :interpolate-missing-data="false"
      />
      <VisPlotline
        v-if="threshold"
        axis="y"
        :value="threshold.value"
        line-style="solid"
        :line-width="1"
        :color="chartColors.threshold"
        :label-text="threshold.label"
        label-position="top-right"
        :label-color="chartColors.muted"
        :label-size="10"
      />
      <VisPlotline
        v-if="guideAt !== null"
        axis="x"
        :value="guideAt"
        line-style="solid"
        :line-width="1"
        :color="chartColors.guide"
      />
      <VisScatter
        v-if="markers.length > 0"
        :data="markers"
        :x="markerX"
        :y="markerY"
        :size="markerSize"
        :color="markerColor"
        :stroke-color="markerStroke"
        :stroke-width="markerStrokeWidth"
        :label="markerLabel"
        label-position="bottom"
        :label-color="markerLabelColor"
        :label-hide-overlapping="false"
      />
      <VisAxis
        type="x"
        :tick-values="tickValues"
        :tick-format="xTickFormat"
        :tick-text-align="xTickAlign"
        tick-text-fit-mode="trim"
        :tick-text-width="240"
        :grid-line="false"
        :domain-line="false"
        :tick-line="false"
      />
      <VisAxis
        type="y"
        :tick-values="yTicks"
        :num-ticks="4"
        :tick-format="yTickFormatter"
        :domain-line="false"
        :tick-line="false"
      />
    </VisXYContainer>
  </div>
</template>
