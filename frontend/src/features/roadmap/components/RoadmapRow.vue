<script setup lang="ts">
import { computed } from 'vue'

import RoadmapDot from '@/features/roadmap/components/RoadmapDot.vue'
import { metaLabel, subLabel, type NeighbourCounts } from '@/features/roadmap/utils/labels'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

const props = defineProps<{
  node: RoadmapNode
  blocked: boolean
  /** Declared known by the caller and not practiced yet: it asks to be checked. */
  known?: boolean
  counts: NeighbourCounts
  now: Date
}>()

defineEmits<{ pick: [] }>()

const meta = computed(() => metaLabel(props.node, props.blocked, 'Bloq.', props.known))
const sub = computed(() => subLabel(props.node, props.counts, props.now, props.known))
const overdue = computed(() => props.node.state?.is_overdue === true)
</script>

<template>
  <button
    type="button"
    class="focus-ring flex min-h-16 w-full items-center gap-3 border-b border-hairline px-5 py-3 text-left transition-colors duration-200 ease-out active:bg-surface-2"
    @click="$emit('pick')"
  >
    <RoadmapDot :strength="node.state?.strength ?? null" size="lg" />
    <span class="flex min-w-0 flex-1 flex-col gap-1">
      <span class="truncate text-base font-medium">{{ node.name }}</span>
      <span class="truncate text-xs" :class="overdue ? 'text-danger' : 'text-on-surface-variant'">
        {{ sub }}
      </span>
    </span>
    <span
      class="tabular shrink-0 font-mono text-ui font-semibold"
      :class="overdue ? 'text-danger' : 'text-on-surface-variant'"
    >
      {{ meta }}
    </span>
    <i
      class="bi bi-chevron-right shrink-0 text-micro text-on-surface-variant/60"
      aria-hidden="true"
    />
  </button>
</template>
