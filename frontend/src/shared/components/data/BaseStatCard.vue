<script setup lang="ts">
import { computed } from 'vue'

import BaseCard from '@/shared/components/ui/BaseCard.vue'
import { TONE_TEXT, TONE_TINT, type Tone } from '@/shared/utils/tone'

const props = withDefaults(
  defineProps<{
    label: string
    value: number | string
    icon?: string
    /** Smaller word after the value, e.g. "patrones". */
    unit?: string
    /** Smaller number for dense rows of cards; the default slot adds a caption below it. */
    compact?: boolean
    /** Colors the value, tints the icon and adds an accent edge, so the figure reads at a glance. */
    tone?: Tone
    /** Sentence-case label and a smaller value, for dense grids of many cards. */
    subtle?: boolean
  }>(),
  { icon: '', unit: '', compact: false, tone: 'default', subtle: false },
)

/** Accent edge of each tone; the value and the icon tile take the shared tone colors. */
const EDGE: Record<Exclude<Tone, 'default'>, string> = {
  telemetry: 'border-l-telemetry-cyan',
  success: 'border-l-success',
  warning: 'border-l-warning',
  danger: 'border-l-danger',
}

const look = computed(() => {
  const tone = props.tone
  if (tone === 'default') return null

  return {
    edge: EDGE[tone],
    icon: `${TONE_TINT[tone]} ${TONE_TEXT[tone]}`,
    value: TONE_TEXT[tone],
  }
})
</script>

<template>
  <BaseCard
    class="group transition duration-200 hover:-translate-y-0.5 hover:border-hairline-hover motion-reduce:hover:translate-y-0"
    :class="look ? ['border-l-2', look.edge] : ''"
  >
    <div class="flex flex-col" :class="compact ? 'gap-1.5' : 'gap-3.5'">
      <div class="flex items-center justify-between gap-3">
        <span
          class="min-w-0 leading-tight"
          :class="subtle ? 'text-xs font-medium text-on-surface-variant' : 'field-label'"
        >
          {{ label }}
        </span>
        <span
          v-if="icon && look"
          class="inline-flex h-6 w-6 flex-none items-center justify-center rounded-md"
          :class="look.icon"
        >
          <i :class="['bi', icon, 'text-xs']" aria-hidden="true" />
        </span>
        <i
          v-else-if="icon"
          :class="[
            'bi',
            icon,
            'text-[0.8125rem] text-on-surface-variant/70 transition-colors group-hover:text-telemetry-cyan',
          ]"
          aria-hidden="true"
        />
      </div>
      <span class="flex items-baseline gap-1.5">
        <span
          class="tabular leading-none tracking-tight"
          :class="
            subtle
              ? ['text-lg font-semibold', look ? look.value : 'text-on-surface']
              : compact
                ? ['font-mono text-2xl font-bold', look ? look.value : 'text-on-surface']
                : 'font-mono text-[2.5rem] font-bold text-telemetry-cyan'
          "
        >
          {{ value }}
        </span>
        <span
          v-if="unit"
          class="font-medium text-on-surface-variant"
          :class="subtle ? 'text-xs' : 'text-[0.8125rem]'"
        >
          {{ unit }}
        </span>
      </span>
      <div v-if="$slots.default" class="text-[0.6875rem] text-on-surface-variant">
        <slot />
      </div>
    </div>
  </BaseCard>
</template>
