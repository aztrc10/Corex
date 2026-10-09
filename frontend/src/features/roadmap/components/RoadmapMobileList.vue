<script setup lang="ts">
import { computed } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { tierNote } from '@/shared/utils/tier'
import RoadmapRow from '@/features/roadmap/components/RoadmapRow.vue'
import RoadmapTierTabs from '@/features/roadmap/components/RoadmapTierTabs.vue'
import type { BoardColumn } from '@/features/roadmap/utils/board'
import type { NeighbourCounts } from '@/features/roadmap/utils/labels'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

const props = defineProps<{
  tiers: BoardColumn[]
  tier: number | null
  rows: RoadmapNode[]
  blockedIds: Set<number>
  /** Patterns the caller declared they know. */
  knownIds?: ReadonlySet<number>
  neighbours: (id: number) => NeighbourCounts
  now: Date
}>()

defineEmits<{
  pick: [id: number]
  'update:tier': [tier: number]
  reset: []
}>()

const nextTier = computed(() => {
  const index = props.tiers.findIndex((column) => column.tier === props.tier)

  return index === -1 ? null : (props.tiers[index + 1] ?? null)
})
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
    <RoadmapTierTabs
      :tiers="tiers"
      :model-value="tier"
      @update:model-value="$emit('update:tier', $event)"
    />

    <div class="flex items-baseline gap-2 px-5 pt-4 pb-2">
      <h2 class="text-base font-bold tracking-tight">Tier {{ tier }}</h2>
      <span class="text-xs text-on-surface-variant">{{ tierNote(tier ?? 0) }}</span>
    </div>

    <RoadmapRow
      v-for="node in rows"
      :key="node.id"
      :node="node"
      :blocked="blockedIds.has(node.id)"
      :known="knownIds?.has(node.id) ?? false"
      :counts="neighbours(node.id)"
      :now="now"
      @pick="$emit('pick', node.id)"
    />

    <div v-if="rows.length === 0" class="flex flex-col items-center gap-3 px-8 py-13 text-center">
      <i class="bi bi-search text-base text-on-surface-variant" aria-hidden="true" />
      <p class="text-sm text-on-surface-variant">
        Ningún patrón de este tier coincide con el filtro.
      </p>
      <BaseButton variant="ghost" size="md" @click="$emit('reset')">Limpiar filtros</BaseButton>
    </div>

    <!-- The tier tabs are at the top of a list the thumb has just scrolled past; this is the way
         forward without scrolling back up for it. -->
    <button
      v-if="nextTier"
      type="button"
      class="focus-ring flex min-h-15 w-full items-center justify-between gap-3 border-t border-hairline px-5 py-4 text-left text-ui text-on-surface-variant transition-colors duration-200 ease-out active:bg-surface-2"
      @click="$emit('update:tier', nextTier.tier)"
    >
      Siguiente: Tier {{ nextTier.tier }} · {{ tierNote(nextTier.tier) }}
      <i class="bi bi-arrow-right" aria-hidden="true" />
    </button>
  </div>
</template>
