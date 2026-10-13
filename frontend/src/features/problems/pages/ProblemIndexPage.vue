<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import BasePagination from '@/shared/components/data/BasePagination.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import ProblemCardList from '@/features/problems/components/ProblemCardList.vue'
import ProblemFilters from '@/features/problems/components/ProblemFilters.vue'
import ProblemLinkLookup from '@/features/problems/components/ProblemLinkLookup.vue'
import ProblemsTable from '@/features/problems/components/ProblemsTable.vue'
import { useProblemsStore } from '@/features/problems/stores/problemsStore'

const FIELD_LABEL: Record<string, string> = {
  problem_name: 'Nombre',
  difficulty: 'Dificultad',
  platform: 'Plataforma',
  pattern: 'Patrón',
}

const store = useProblemsStore()

onMounted(() => {
  store.load()
  store.loadPatternOptions()
})

const subtitle = computed(() => {
  const meta = store.meta
  if (!meta || meta.total === 0)
    return 'Los problemas que el equipo revisó y conectó con sus patrones.'

  return `${meta.total} ${meta.total === 1 ? 'problema' : 'problemas'} · mostrando ${meta.from}–${meta.to}`
})

const fieldError = computed(() => {
  const [field, messages] = Object.entries(store.fieldErrors)[0] ?? []

  return field && messages?.[0]
    ? { field: FIELD_LABEL[field] ?? field, message: messages[0] }
    : null
})

// A known empty answer stays on screen while the same query reloads; only an unknown one waits.
const showSkeleton = computed(
  () =>
    store.items.length === 0 &&
    (store.status === 'loading' || store.status === 'idle') &&
    !store.isEmpty,
)
const refreshing = computed(() => store.status === 'loading' && store.items.length > 0)

/** The results, which a new page brings back into view. */
const results = ref<HTMLElement | null>(null)
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Problemas" :subtitle="subtitle" />

    <ProblemLinkLookup />

    <ProblemFilters
      v-if="store.status !== 'error'"
      :filters="store.filters"
      :pattern-options="store.patternOptions"
      @update="store.setFilters($event)"
      @clear="store.clearFilters()"
    />

    <AlertMessage v-if="fieldError" icon="bi-exclamation-triangle-fill">
      <span class="font-semibold">{{ fieldError.field }}:</span> {{ fieldError.message }}
    </AlertMessage>

    <BaseTableSkeleton v-if="showSkeleton" :rows="6" message="Cargando los problemas…" />

    <BaseEmptyState
      v-else-if="store.status === 'error'"
      icon="bi-exclamation-triangle"
      tone="danger"
      title="No pudimos cargar los problemas"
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
      v-else-if="store.isEmpty && store.hasFilters"
      icon="bi-funnel"
      title="Ningún problema coincide"
      description="Prueba con otro nombre o quita algún filtro. Si tienes el link, pégalo arriba."
    >
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-x-lg"
        icon-position="leading"
        @click="store.clearFilters()"
      >
        Limpiar filtros
      </BaseButton>
    </BaseEmptyState>

    <BaseEmptyState
      v-else-if="store.isEmpty"
      icon="bi-inboxes"
      title="Todavía no hay problemas"
      description="Cuando el equipo publique el catálogo, aparecerá aquí."
    />

    <div
      v-else
      ref="results"
      tabindex="-1"
      class="state-in scroll-mt-header outline-none"
      :aria-busy="refreshing"
      :class="refreshing ? 'opacity-60 transition-opacity' : ''"
    >
      <ProblemCardList class="md:hidden" :problems="store.items" />
      <ProblemsTable class="max-md:hidden" :problems="store.items">
        <template #footer>
          <BasePagination
            v-if="store.meta"
            :current-page="store.meta.current_page"
            :last-page="store.meta.last_page"
            :from="store.meta.from"
            :to="store.meta.to"
            :total="store.meta.total"
            item-label="problemas"
            :reveal="results"
        @update:page="store.setFilters({ page: $event })"
          />
        </template>
      </ProblemsTable>
      <BasePagination
        v-if="store.meta && store.meta.last_page > 1"
        class="mt-3 md:hidden"
        :current-page="store.meta.current_page"
        :last-page="store.meta.last_page"
        :reveal="results"
        @update:page="store.setFilters({ page: $event })"
      />
    </div>
  </section>
</template>
