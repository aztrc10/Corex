<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import { useMediaQuery } from '@/shared/composables/useMediaQuery'
import { plural } from '@/shared/utils/format'
import { revealStart } from '@/shared/utils/reveal'
import { GOAL_SCOPE_LABEL } from '@/shared/utils/practice'
import RoadmapBoard from '@/features/roadmap/components/RoadmapBoard.vue'
import RoadmapDetail from '@/features/roadmap/components/RoadmapDetail.vue'
import RoadmapDetailWindow from '@/features/roadmap/components/RoadmapDetailWindow.vue'
import RoadmapFilterTabs from '@/features/roadmap/components/RoadmapFilterTabs.vue'
import RoadmapLegendBar from '@/features/roadmap/components/RoadmapLegendBar.vue'
import RoadmapMobileList from '@/features/roadmap/components/RoadmapMobileList.vue'
import RoadmapPracticeLink from '@/features/roadmap/components/RoadmapPracticeLink.vue'
import RoadmapSkeleton from '@/features/roadmap/components/RoadmapSkeleton.vue'
import { layoutBoard } from '@/features/roadmap/utils/board'
import { BOARD_FILTERS, LIST_FILTERS } from '@/features/roadmap/utils/filters'
import { useRoadmapStore, type RoadmapScope } from '@/features/roadmap/stores/roadmapStore'

const store = useRoadmapStore()

// Only the relative "próximo repaso" labels depend on the clock; the map itself never does, so it
// is read once instead of on every render.
const now = new Date()

// The board and the phone list are different trees, not one tree restyled: the list has no canvas
// and the detail is a teleported sheet, so only one of them may be mounted at a time. A phone on
// its side is still a phone: too short for the board and its floating detail, it keeps the list.
const isBoard = useMediaQuery('(min-width: 48rem) and (min-height: 30rem)')

const board = ref<HTMLElement | null>(null)

// Turning a tablet or resizing a window swaps the trees under an open detail: the board takes over
// at whatever scroll the list left, so it is brought back into view, its detail in the corner.
watch(isBoard, async (nowBoard) => {
  if (!nowBoard || store.selectedId === null) return

  await nextTick()
  revealStart(board.value, { focus: true })
})

// Escape leaves the focused pattern. The sheet has its own handler inside BaseModal, so this only
// ever fires for the board's floating panel.
function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape' && store.selectedId !== null && isBoard.value) {
    event.preventDefault()
    store.clearSelection()
  }
}

onMounted(() => {
  store.load()
  window.addEventListener('keydown', onKeydown)
})

onUnmounted(() => window.removeEventListener('keydown', onKeydown))

const subtitle = computed(() => {
  if (store.status === 'error' || store.nodes.length === 0) return ''

  const total = store.scopedNodes.length
  const tiers = store.tiers.length
  const parts = [
    `${total} ${plural(total, 'patrón', 'patrones')} en ${tiers} ${plural(tiers, 'tier', 'tiers')}`,
    `${store.practicedCount} en práctica`,
  ]
  const overdue = store.overdueCount
  if (overdue > 0) parts.push(`${overdue} ${plural(overdue, 'vencido', 'vencidos')}`)

  return parts.join(' · ')
})

// A known empty roadmap stays on screen while a revisit reloads it.
const showSkeleton = computed(
  () => store.status === 'loading' && store.nodes.length === 0 && !store.isEmpty,
)
const showContent = computed(() => store.nodes.length > 0 && store.status !== 'error')

/** Tier columns for the phone's tab strip: the same counters and meters the board draws. */
const tierColumns = computed(() => layoutBoard(store.scopedNodes, store.visibleNodes).columns)

/** The user's goal or the whole catalogue; shown only when the goal is narrower than the catalogue. */
const scopeOptions = computed(() => [
  { value: 'mine', label: store.goal ? GOAL_SCOPE_LABEL[store.goal] : 'Mi objetivo' },
  { value: 'all', label: 'Todo el catálogo' },
])

function nodesFrom(ids: number[]) {
  return ids
    .map((id) => store.byId.get(id))
    .filter((node): node is NonNullable<typeof node> => node !== undefined)
}

const prerequisites = computed(() => nodesFrom(store.selectedPrerequisiteIds))
const dependents = computed(() => nodesFrom(store.selectedDependentIds))
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Roadmap" :subtitle="subtitle" />

    <div
      v-if="showSkeleton"
      role="status"
      aria-live="polite"
      class="loading-in"
    >
      <RoadmapSkeleton :board="isBoard" />
      <span class="sr-only">Cargando el roadmap…</span>
    </div>

    <BaseEmptyState
      v-else-if="store.status === 'error'"
      icon="bi-exclamation-triangle"
      tone="danger"
      title="No pudimos cargar el roadmap"
      :description="store.error || 'El servicio no respondió. Inténtalo otra vez en un momento.'"
    >
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-arrow-clockwise"
        icon-position="leading"
        @click="store.load()"
      >
        Reintentar
      </BaseButton>
    </BaseEmptyState>

    <BaseEmptyState
      v-else-if="store.isEmpty"
      icon="bi-diagram-3"
      title="Aún no hay patrones en el roadmap"
      description="Cuando el equipo publique el catálogo, el mapa aparecerá aquí."
    />

    <div v-else-if="showContent" class="state-in flex flex-col gap-4">
      <BaseSegmented
        v-if="store.hasScopeChoice"
        plain
        hide-label
        label="Patrones que ves"
        class="sm:w-[22rem] sm:self-start"
        :options="scopeOptions"
        :model-value="store.scope"
        @update:model-value="store.setScope($event as RoadmapScope)"
      />

      <RoadmapFilterTabs
        :filters="isBoard ? BOARD_FILTERS : LIST_FILTERS"
        :appearance="isBoard ? 'chips' : 'tabs'"
        :model-value="store.filter"
        :counts="store.counts"
        @update:model-value="store.setFilter($event)"
      />

      <!-- Board: the map owns the full width and the detail floats over it. -->
      <div
        v-if="isBoard"
        ref="board"
        data-tour="roadmap-board"
        tabindex="-1"
        class="relative scroll-mt-header overflow-hidden rounded-lg border border-hairline bg-surface outline-none card-depth"
      >
        <RoadmapBoard
          :nodes="store.scopedNodes"
          :visible="store.visibleNodes"
          :selected-id="store.selectedId"
          :near-ids="store.nearIds"
          :blocked-ids="store.blockedIds"
          :known-ids="store.knownIds"
          :prerequisite-ids="store.selectedPrerequisiteIds"
          :dependent-ids="store.selectedDependentIds"
          @pick="store.select($event)"
          @reset="store.resetFilters()"
        />
        <RoadmapLegendBar />

        <RoadmapDetailWindow
          v-if="store.selectedNode"
          :title="store.selectedNode.name"
          @close="store.clearSelection()"
        >
          <RoadmapDetail
            dense
            :node="store.selectedNode"
            :prerequisites="prerequisites"
            :dependents="dependents"
            :blocked-ids="store.blockedIds"
            :known-ids="store.knownIds"
            @pick="store.jumpTo($event)"
          />

          <RoadmapPracticeLink
            dense
            :slug="store.selectedNode.slug"
            :name="store.selectedNode.name"
          />
        </RoadmapDetailWindow>
      </div>

      <!-- Phone: one tier per screen. The arrows become navigation inside the sheet. -->
      <RoadmapMobileList
        v-else
        data-tour="roadmap-board"
        :tiers="tierColumns"
        :tier="store.activeTier"
        :rows="store.visibleInTier"
        :blocked-ids="store.blockedIds"
        :known-ids="store.knownIds"
        :neighbours="store.neighbours"
        :now="now"
        @pick="store.select($event)"
        @update:tier="store.setTier($event)"
        @reset="store.resetFilters()"
      />
    </div>

    <BaseModal
      v-if="!isBoard"
      :open="store.selectedNode !== null"
      @close="store.clearSelection()"
    >
      <template #header>
        <h2 class="text-base font-bold tracking-tight">
          {{ store.selectedNode?.name }}
        </h2>
      </template>

      <RoadmapDetail
        v-if="store.selectedNode"
        :node="store.selectedNode"
        :prerequisites="prerequisites"
        :dependents="dependents"
        :blocked-ids="store.blockedIds"
        :known-ids="store.knownIds"
        @pick="store.jumpTo($event)"
      />

      <template #footer>
        <RoadmapPracticeLink
          v-if="store.selectedNode"
          :slug="store.selectedNode.slug"
          :name="store.selectedNode.name"
        />
      </template>
    </BaseModal>
  </section>
</template>
