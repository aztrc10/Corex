<script setup lang="ts">
import { computed } from 'vue'

import RoadmapDot from '@/features/roadmap/components/RoadmapDot.vue'
import { ROW_H, type NodePosition } from '@/features/roadmap/utils/board'
import { metaLabel } from '@/features/roadmap/utils/labels'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

const props = defineProps<{
  node: RoadmapNode
  position: NodePosition
  /** Set by the board, which shares the available width between the tier columns. */
  width: number
  active: boolean
  /** The selected pattern's direct neighbour: stays lit while the rest dims. */
  near: boolean
  /** Something else is selected and this pattern is not next to it. */
  dimmed: boolean
  blocked: boolean
}>()

defineEmits<{ pick: [] }>()

const meta = computed(() => metaLabel(props.node, props.blocked))

const statusIcon = computed(() => {
  if (props.node.state?.is_overdue) return 'bi-record-circle'

  return props.blocked ? 'bi-lock-fill' : ''
})
</script>

<template>
  <button
    type="button"
    :aria-pressed="active"
    :aria-label="`${node.name}, ${meta}`"
    :title="`${node.name} · Tier ${node.tier}`"
    class="focus-ring absolute flex items-center gap-2 rounded-[0.4375rem] border px-2.5 text-left transition-[opacity,border-color,box-shadow,background-color] duration-200 ease-out"
    :class="[
      active
        ? 'border-primary bg-primary/8 shadow-[0_0_0_3px_rgba(0,102,254,0.14)]'
        : near
          ? 'border-hairline-hover bg-surface'
          : 'border-hairline bg-surface',
      dimmed ? 'opacity-30' : 'opacity-100',
    ]"
    :style="{
      left: `${position.x}px`,
      top: `${position.y}px`,
      width: `${width}px`,
      height: `${ROW_H}px`,
    }"
    @click="$emit('pick')"
  >
    <RoadmapDot :strength="node.state?.strength ?? null" />
    <span class="min-w-0 flex-1 truncate text-xs font-medium">{{ node.name }}</span>
    <i
      v-if="statusIcon"
      :class="[
        'bi',
        statusIcon,
        'shrink-0 text-[0.5625rem]',
        node.state?.is_overdue ? 'text-danger' : 'text-on-surface-variant/60',
      ]"
      aria-hidden="true"
    />
    <span
      class="tabular shrink-0 font-mono text-[0.625rem] font-semibold whitespace-nowrap"
      :class="node.state?.is_overdue ? 'text-danger' : 'text-on-surface-variant'"
    >
      {{ meta }}
    </span>
  </button>
</template>
