<script setup lang="ts">
import { computed } from 'vue'

import RoadmapDot from '@/features/roadmap/components/RoadmapDot.vue'
import { metaLabel, subLabel, type NeighbourCounts } from '@/features/roadmap/utils/labels'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

const props = defineProps<{
  node: RoadmapNode
  blocked: boolean
  counts: NeighbourCounts
  now: Date
}>()

defineEmits<{ pick: [] }>()

const meta = computed(() => metaLabel(props.node, props.blocked, 'Bloq.'))
const sub = computed(() => subLabel(props.node, props.counts, props.now))
const overdue = computed(() => props.node.state?.is_overdue === true)
</script>

<template>
  <button
    type="button"
    class="focus-ring flex min-h-16 w-full items-center gap-3.25 border-b border-hairline px-5 py-2.75 text-left transition-colors duration-200 ease-out active:bg-surface-2"
    @click="$emit('pick')"
  >
    <RoadmapDot :strength="node.state?.strength ?? null" size="lg" />
    <span class="flex min-w-0 flex-1 flex-col gap-0.75">
      <span class="truncate text-[0.9375rem] font-medium">{{ node.name }}</span>
      <span class="truncate text-xs" :class="overdue ? 'text-danger' : 'text-on-surface-variant'">
        {{ sub }}
      </span>
    </span>
    <span
      class="tabular shrink-0 font-mono text-[0.8125rem] font-semibold"
      :class="overdue ? 'text-danger' : 'text-on-surface-variant'"
    >
      {{ meta }}
    </span>
    <i
      class="bi bi-chevron-right shrink-0 text-[0.625rem] text-on-surface-variant/60"
      aria-hidden="true"
    />
  </button>
</template>
