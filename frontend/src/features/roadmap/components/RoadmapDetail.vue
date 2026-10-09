<script setup lang="ts">
import { computed } from 'vue'

import TierChip from '@/shared/components/ui/TierChip.vue'
import RoadmapDot from '@/features/roadmap/components/RoadmapDot.vue'
import RoadmapStrengthChip from '@/features/roadmap/components/RoadmapStrengthChip.vue'
import { metaLabel } from '@/features/roadmap/utils/labels'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

// The body of the detail, identical on both breakpoints — only the shell around it changes (a
// floating aside on the board, a bottom sheet on the phone). It answers two questions and no
// others: what this pattern needs, and what it opens. Both lists are related patterns, so they
// share one row: same shape, same dot, same way to jump to it.
const props = withDefaults(
  defineProps<{
    node: RoadmapNode
    prerequisites: RoadmapNode[]
    dependents: RoadmapNode[]
    blockedIds: Set<number>
    /** Patterns the caller declared they know. */
    knownIds?: ReadonlySet<number>
    /** Tightens every row for the 17.5rem panel, where a pointer does the aiming. */
    dense?: boolean
  }>(),
  { dense: false },
)

defineEmits<{ pick: [id: number] }>()

const sections = computed(() => [
  {
    label: 'Necesita',
    nodes: props.prerequisites,
    empty: 'Puedes empezar aquí sin nada previo.',
  },
  { label: 'Desbloquea', nodes: props.dependents, empty: 'Es un patrón final de su rama.' },
])
</script>

<template>
  <div class="flex flex-col" :class="dense ? 'gap-3' : 'gap-5'">
    <div class="flex flex-wrap items-center gap-2">
      <RoadmapStrengthChip :strength="node.state?.strength ?? null" />
      <TierChip :tier="node.tier" long />
    </div>

    <section v-for="section in sections" :key="section.label" class="flex flex-col gap-2">
      <h3 class="field-label">{{ section.label }} ({{ section.nodes.length }})</h3>
      <ul v-if="section.nodes.length > 0" class="flex flex-col gap-2">
        <li v-for="related in section.nodes" :key="related.id">
          <button
            type="button"
            class="focus-ring flex w-full items-center gap-3 rounded-lg border border-hairline bg-surface card-depth text-left transition-[border-color,background-color] duration-200 ease-out hover:border-hairline-hover hover:bg-surface-2"
            :class="dense ? 'min-h-9 px-3 py-2' : 'min-h-13 px-3 py-3'"
            @click="$emit('pick', related.id)"
          >
            <RoadmapDot :strength="related.state?.strength ?? null" :size="dense ? 'md' : 'lg'" />
            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
              <span class="truncate" :class="dense ? 'text-xs' : 'text-sm font-medium'">
                {{ related.name }}
              </span>
              <span v-if="!dense" class="tabular font-mono text-xs text-on-surface-variant">
                Tier {{ related.tier }} ·
                {{ metaLabel(related, blockedIds.has(related.id), 'Bloq.', knownIds?.has(related.id)) }}
              </span>
            </span>
            <span v-if="dense" class="tabular shrink-0 font-mono text-xs text-on-surface-variant">
              {{ metaLabel(related, blockedIds.has(related.id), '—', knownIds?.has(related.id)) }}
            </span>
            <i
              v-else
              class="bi bi-arrow-up-right shrink-0 text-micro text-on-surface-variant"
              aria-hidden="true"
            />
          </button>
        </li>
      </ul>
      <p v-else class="text-on-surface-variant" :class="dense ? 'text-xs' : 'text-ui'">
        {{ section.empty }}
      </p>
    </section>
  </div>
</template>
