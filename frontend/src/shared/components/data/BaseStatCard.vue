<script setup lang="ts">
import BaseCard from '@/shared/components/ui/BaseCard.vue'

withDefaults(
  defineProps<{
    label: string
    value: number | string
    icon?: string
    /** Smaller word after the value, e.g. "patrones". */
    unit?: string
    /** Smaller number for dense rows of cards; the default slot adds a caption below it. */
    compact?: boolean
  }>(),
  { icon: '', unit: '', compact: false },
)
</script>

<template>
  <BaseCard
    class="group transition duration-200 hover:-translate-y-0.5 hover:border-hairline-hover motion-reduce:hover:translate-y-0"
  >
    <div class="flex flex-col" :class="compact ? 'gap-1.5' : 'gap-3.5'">
      <div class="flex items-center justify-between gap-3">
        <span class="field-label">{{ label }}</span>
        <i
          v-if="icon"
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
          class="tabular font-mono font-bold leading-none tracking-tight"
          :class="compact ? 'text-2xl text-on-surface' : 'text-[2.5rem] text-telemetry-cyan'"
        >
          {{ value }}
        </span>
        <span v-if="unit" class="text-[0.8125rem] font-medium text-on-surface-variant">
          {{ unit }}
        </span>
      </span>
      <div v-if="$slots.default" class="text-[0.6875rem] text-on-surface-variant">
        <slot />
      </div>
    </div>
  </BaseCard>
</template>
