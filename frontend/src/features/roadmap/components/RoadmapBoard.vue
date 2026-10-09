<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { tierNote } from '@/shared/utils/tier'
import RoadmapEdges, { type StyledEdge } from '@/features/roadmap/components/RoadmapEdges.vue'
import RoadmapMeter from '@/features/roadmap/components/RoadmapMeter.vue'
import RoadmapPill from '@/features/roadmap/components/RoadmapPill.vue'
import {
  boardScrollLeft,
  layoutBoard,
  routeNearEdges,
  PANEL_RESERVE,
  type BoardColumn,
} from '@/features/roadmap/utils/board'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

const props = defineProps<{
  /** The whole catalogue: it decides which columns exist and what the counters compare against. */
  nodes: RoadmapNode[]
  /** What survived the filter, and the only patterns that get a place on the board. */
  visible: RoadmapNode[]
  selectedId: number | null
  nearIds: Set<number>
  blockedIds: Set<number>
  /** Patterns the caller declared they know. */
  knownIds?: ReadonlySet<number>
  prerequisiteIds: number[]
  dependentIds: number[]
}>()

const emit = defineEmits<{ pick: [id: number]; reset: [] }>()

const scroller = ref<HTMLElement | null>(null)
/** Content width of the scroller, so the columns can share it instead of leaving a gap. */
const available = ref(0)
/** The scroller's left padding, which offsets content coordinates from screen ones. */
const padLeft = ref(0)
let observer: ResizeObserver | undefined

function measure() {
  const el = scroller.value
  if (!el) return

  const style = getComputedStyle(el)
  const left = parseFloat(style.paddingLeft)
  padLeft.value = left
  available.value = Math.max(0, el.clientWidth - left - parseFloat(style.paddingRight))
}

/**
 * Slack the board grows by while the window is open, so there is somewhere to scroll the selection
 * to. It is added *after* the layout, never taken out of `available`: the columns must keep the
 * width they already had, or every pill would shift the moment a window opened over them.
 */
const reserve = computed(() => (props.selectedId === null ? 0 : PANEL_RESERVE))

onMounted(() => {
  measure()
  // jsdom has no ResizeObserver; without it the board simply keeps its minimum column width.
  if (typeof ResizeObserver === 'undefined' || !scroller.value) return

  observer = new ResizeObserver(measure)
  observer.observe(scroller.value)
})

onBeforeUnmount(() => observer?.disconnect())

const layout = computed(() => layoutBoard(props.nodes, props.visible, available.value))

const edges = computed<StyledEdge[]>(() =>
  routeNearEdges(
    layout.value.pos,
    props.selectedId,
    props.prerequisiteIds,
    props.dependentIds,
    layout.value.colW,
  ).map(({ d, arrow }) => ({
    // One color for every connector: they only ever appear around the selected pattern, so they
    // mark a relationship, not a strength — the pills already carry the strengths.
    d,
    arrow,
    stroke: 'var(--color-primary)',
    width: 1.6,
    opacity: 0.9,
  })),
)

function counterFor(column: BoardColumn): string {
  return column.shown === column.total ? String(column.total) : `${column.shown}/${column.total}`
}

function prefersReducedMotion(): boolean {
  return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
}

// Selecting a pattern slides it out from under the detail window, which the extra `reserve` has
// just made room for. `nextTick` lets that width land first, or there would be nothing to scroll to.
watch(
  () => props.selectedId,
  async (id) => {
    if (id === null) return
    await nextTick()

    const el = scroller.value
    if (!el) return

    el.scrollTo({
      left: boardScrollLeft({
        pos: layout.value.pos,
        colW: layout.value.colW,
        selectedId: id,
        nearIds: props.nearIds,
        clientWidth: el.clientWidth,
        padLeft: padLeft.value,
        scrollLeft: el.scrollLeft,
      }),
      behavior: prefersReducedMotion() ? 'auto' : 'smooth',
    })
  },
)
</script>

<template>
  <div ref="scroller" class="max-h-[36rem] overflow-auto px-4 pt-4 pb-4">
    <div
      class="relative mx-auto"
      :style="{
        width: `${layout.width + reserve}px`,
        height: `${layout.height}px`,
        isolation: 'isolate',
      }"
    >
      <div
        v-for="column in layout.columns"
        :key="column.tier"
        class="absolute top-0 z-0 flex flex-col gap-2"
        :style="{ left: `${column.x}px`, width: `${layout.colW}px` }"
      >
        <div class="flex items-baseline justify-between gap-2">
          <span class="tabular font-mono text-xs font-semibold tracking-[0.04em]">
            Tier {{ column.tier }}
          </span>
          <span class="tabular font-mono text-micro text-on-surface-variant">
            {{ counterFor(column) }}
          </span>
        </div>
        <span class="text-micro font-semibold tracking-[0.09em] text-on-surface-variant uppercase">
          {{ tierNote(column.tier) }}
        </span>
        <RoadmapMeter :value="column.progress" />
      </div>

      <RoadmapEdges class="z-1" :edges="edges" :width="layout.width" :height="layout.height" />

      <RoadmapPill
        v-for="node in visible"
        :key="node.id"
        class="z-2"
        :node="node"
        :position="layout.pos.get(node.id) ?? { x: 0, y: 0 }"
        :width="layout.colW"
        :active="selectedId === node.id"
        :near="nearIds.has(node.id)"
        :dimmed="selectedId !== null && !nearIds.has(node.id)"
        :blocked="blockedIds.has(node.id)"
        :known="knownIds?.has(node.id) ?? false"
        @pick="emit('pick', node.id)"
      />

      <div
        v-if="visible.length === 0"
        class="absolute top-[4.375rem] left-0 z-2 flex w-full flex-col items-center gap-2 text-center"
      >
        <i class="bi bi-search text-base text-on-surface-variant" aria-hidden="true" />
        <p class="text-ui text-on-surface-variant">Ningún patrón coincide con el filtro.</p>
        <BaseButton variant="ghost" size="sm" @click="emit('reset')">Limpiar filtros</BaseButton>
      </div>
    </div>
  </div>
</template>
