<script setup lang="ts">
import TierChip from '@/shared/components/ui/TierChip.vue'
import RoadmapDot from '@/features/roadmap/components/RoadmapDot.vue'
import RoadmapStrengthChip from '@/features/roadmap/components/RoadmapStrengthChip.vue'
import { metaLabel } from '@/features/roadmap/utils/labels'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

// The body of the detail, identical on both breakpoints — only the shell around it changes (a
// floating aside on the board, a bottom sheet on the phone). It answers two questions and no
// others: what this pattern needs, and what it opens.
withDefaults(
  defineProps<{
    node: RoadmapNode
    prerequisites: RoadmapNode[]
    dependents: RoadmapNode[]
    blockedIds: Set<number>
    /** Tightens every row for the 17.5rem panel, where a pointer does the aiming. */
    dense?: boolean
  }>(),
  { dense: false },
)

defineEmits<{ pick: [id: number] }>()
</script>

<template>
  <div class="flex flex-col" :class="dense ? 'gap-3' : 'gap-5'">
    <div class="flex flex-wrap items-center gap-2">
      <RoadmapStrengthChip :strength="node.state?.strength ?? null" />
      <TierChip :tier="node.tier" long />
    </div>

    <section class="flex flex-col gap-2">
      <h3 class="field-label">Necesita ({{ prerequisites.length }})</h3>
      <ul v-if="prerequisites.length > 0" class="flex flex-col gap-2">
        <li v-for="prerequisite in prerequisites" :key="prerequisite.id">
          <button
            type="button"
            class="focus-ring flex w-full items-center gap-3 rounded-lg border border-hairline bg-surface text-left transition-[border-color,background-color] duration-200 ease-out hover:border-hairline-hover hover:bg-surface-2"
            :class="dense ? 'min-h-9 px-3 py-2' : 'min-h-13 px-3 py-3'"
            @click="$emit('pick', prerequisite.id)"
          >
            <RoadmapDot
              :strength="prerequisite.state?.strength ?? null"
              :size="dense ? 'md' : 'lg'"
            />
            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
              <span class="truncate" :class="dense ? 'text-xs' : 'text-sm font-medium'">
                {{ prerequisite.name }}
              </span>
              <span v-if="!dense" class="tabular font-mono text-xs text-on-surface-variant">
                Tier {{ prerequisite.tier }} ·
                {{ metaLabel(prerequisite, blockedIds.has(prerequisite.id), 'Bloq.') }}
              </span>
            </span>
            <span v-if="dense" class="tabular shrink-0 font-mono text-xs text-on-surface-variant">
              {{ metaLabel(prerequisite, blockedIds.has(prerequisite.id)) }}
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
        Puedes empezar aquí sin nada previo.
      </p>
    </section>

    <section class="flex flex-col gap-2">
      <h3 class="field-label">Desbloquea ({{ dependents.length }})</h3>
      <ul v-if="dependents.length > 0" class="flex flex-wrap gap-2">
        <li v-for="dependent in dependents" :key="dependent.id">
          <button
            type="button"
            class="focus-ring inline-flex items-center gap-2 rounded-full border border-hairline bg-surface transition-[border-color,background-color] duration-200 ease-out hover:border-hairline-hover hover:bg-surface-2"
            :class="dense ? 'min-h-8 px-3 py-1 text-xs' : 'min-h-11 px-3 py-2 text-ui'"
            @click="$emit('pick', dependent.id)"
          >
            <RoadmapDot :strength="dependent.state?.strength ?? null" size="sm" />
            {{ dependent.name }}
          </button>
        </li>
      </ul>
      <p v-else class="text-on-surface-variant" :class="dense ? 'text-xs' : 'text-ui'">
        Es un patrón final de su rama.
      </p>
    </section>
  </div>
</template>
