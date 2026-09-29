<script setup lang="ts">
import { computed } from 'vue';
import {
  COMPACT_FRAME,
  curvePath,
  REVIEW_TIME,
  STAGE_FRAME,
  toFrame,
} from '@/features/landing/utils/memoryCurve';

// `forget`: the curve alone. `review`: the reviewed curve over a muted forgetting curve.
// `all`: both at full strength, for the stage that fades them in sequence.
const props = withDefaults(
  defineProps<{ curves: 'forget' | 'review' | 'all'; compact?: boolean }>(),
  { compact: false },
);

const frame = computed(() => (props.compact ? COMPACT_FRAME : STAGE_FRAME));
const forget = computed(() => curvePath('forget', frame.value));
const review = computed(() => curvePath('review', frame.value));
const grid = computed(() =>
  [1, 2 / 3, 1 / 3, 0]
    .map((retention) => {
      const [, y] = toFrame([0, retention], frame.value);
      return `M${frame.value.left} ${y}H${frame.value.right}`;
    })
    .join(''),
);
const marker = computed(() => toFrame([REVIEW_TIME, 1], frame.value));
const axisY = computed(() => frame.value.height - 8);
</script>

<template>
  <svg
    class="landing-diagram"
    :class="{ 'landing-diagram--compact': compact }"
    :viewBox="`0 0 ${frame.width} ${frame.height}`"
    fill="none"
    aria-hidden="true"
    focusable="false"
  >
    <g class="landing-diagram-axis" data-axis>
      <path :d="grid" />
      <template v-if="!compact">
        <text x="0" :y="frame.top + 4">100%</text>
        <text x="8" :y="frame.bottom + 4">0%</text>
      </template>
      <text :x="frame.left" :y="axisY">HOY</text>
      <text v-if="curves !== 'forget'" :x="marker[0]" :y="axisY" text-anchor="middle">7 D</text>
      <text :x="frame.right" :y="axisY" text-anchor="end">30 D</text>
    </g>
    <path
      :d="forget"
      class="landing-curve-forget"
      :class="{ 'landing-curve-forget--muted': curves === 'review' }"
      pathLength="1"
      :data-curve="curves === 'review' ? undefined : 'forget'"
    />
    <template v-if="curves !== 'forget'">
      <path :d="review" class="landing-curve-review" pathLength="1" data-curve="review" />
      <g class="landing-diagram-marker" data-marker>
        <circle :cx="marker[0]" :cy="marker[1]" :r="compact ? 10 : 12" class="landing-marker-halo" />
        <circle :cx="marker[0]" :cy="marker[1]" r="4" class="landing-marker-point" />
        <text :x="marker[0] + (compact ? 16 : 18)" :y="marker[1] - (compact ? 8 : 12)">REPASO</text>
      </g>
    </template>
  </svg>
</template>
