<script setup lang="ts">
import RoadmapMeter from '@/features/roadmap/components/RoadmapMeter.vue'
import type { BoardColumn } from '@/features/roadmap/utils/board'

// The phone's stand-in for the board's horizontal scroll: one tier per screen, with each tab
// carrying the same counter and progress meter the board draws above its columns.
defineProps<{ tiers: BoardColumn[]; modelValue: number | null }>()

defineEmits<{ 'update:modelValue': [tier: number] }>()

function counterFor(tier: BoardColumn): string {
  return tier.shown === tier.total ? String(tier.total) : `${tier.shown}/${tier.total}`
}
</script>

<template>
  <div
    role="tablist"
    aria-label="Tier"
    class="no-scrollbar flex gap-2 overflow-x-auto border-b border-hairline px-5 py-3"
  >
    <button
      v-for="tier in tiers"
      :key="tier.tier"
      type="button"
      role="tab"
      :aria-selected="modelValue === tier.tier"
      class="focus-ring flex min-h-12 min-w-21 shrink-0 flex-col items-start justify-center gap-1.75 rounded-[0.625rem] border px-3.25 py-2.25 transition-[color,background-color,border-color] duration-200 ease-out"
      :class="
        modelValue === tier.tier
          ? 'border-primary bg-primary/9 text-primary'
          : 'border-hairline bg-surface text-on-surface-variant'
      "
      @click="$emit('update:modelValue', tier.tier)"
    >
      <span class="flex items-center gap-1.75">
        <span class="font-mono text-xs font-bold tracking-[0.02em]">T{{ tier.tier }}</span>
        <span class="tabular font-mono text-[0.625rem] opacity-70">{{ counterFor(tier) }}</span>
      </span>
      <RoadmapMeter class="w-full" :value="tier.progress" :active="modelValue === tier.tier" />
    </button>
  </div>
</template>
