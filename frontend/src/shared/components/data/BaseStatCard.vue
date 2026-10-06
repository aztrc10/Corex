<script setup lang="ts">
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import { TONE_TEXT, type StateTone } from '@/shared/utils/tone'

withDefaults(
  defineProps<{
    label: string
    value: number | string
    /** Smaller word after the value, e.g. "patrones". */
    unit?: string
    /** Smaller number for dense rows of cards; the default slot adds a caption below it. */
    compact?: boolean
    /** Colors the value when it states how things are going; a neutral figure stays uncolored. */
    tone?: StateTone
    /** Sentence-case label and a smaller value, for dense grids of many cards. */
    subtle?: boolean
  }>(),
  { unit: '', compact: false, tone: 'default', subtle: false },
)
</script>

<template>
  <BaseCard>
    <div class="flex flex-col" :class="compact ? 'gap-2' : 'gap-4'">
      <span
        class="min-w-0 leading-tight"
        :class="subtle ? 'text-xs font-medium text-on-surface-variant' : 'field-label'"
      >
        {{ label }}
      </span>
      <span class="flex items-baseline gap-2">
        <span
          class="tabular leading-none tracking-tight"
          :class="[
            subtle
              ? 'text-xl font-semibold'
              : compact
                ? 'font-mono text-2xl font-semibold'
                : 'font-mono text-display font-semibold',
            tone === 'default' ? 'text-on-surface' : TONE_TEXT[tone],
          ]"
        >
          {{ value }}
        </span>
        <span
          v-if="unit"
          class="font-medium text-on-surface-variant"
          :class="subtle ? 'text-xs' : 'text-ui'"
        >
          {{ unit }}
        </span>
      </span>
      <div v-if="$slots.default" class="text-xs text-on-surface-variant">
        <slot />
      </div>
    </div>
  </BaseCard>
</template>
