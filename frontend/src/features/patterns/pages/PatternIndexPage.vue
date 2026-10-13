<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'

import BasePagination from '@/shared/components/data/BasePagination.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import { GOAL_SCOPE_LABEL } from '@/shared/utils/practice'
import { useAuthStore } from '@/features/auth/stores/authStore'
import PatternCardList from '@/features/patterns/components/PatternCardList.vue'
import PatternFilters from '@/features/patterns/components/PatternFilters.vue'
import PatternSummaryCards from '@/features/patterns/components/PatternSummaryCards.vue'
import PatternsTable from '@/features/patterns/components/PatternsTable.vue'
import { usePatternsStore } from '@/features/patterns/stores/patternsStore'
import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore'

const FIELD_LABEL: Record<string, string> = {
  pattern_name: 'Nombre',
  tier: 'Tier',
  review: 'Repaso',
  order: 'Orden',
}

const store = usePatternsStore()
const now = new Date()

onMounted(() => store.load())

// The welcome tour opens a real pattern in its detail and progress steps: the first catalogue row.
// The page hands it over, so neither feature's store has to reach into the other.
const onboarding = useOnboardingStore()
watch(
  () => store.items[0]?.slug,
  (slug) => onboarding.providePattern(slug),
  { immediate: true },
)

const subtitle = computed(() => {
  const meta = store.meta
  if (!meta || meta.total === 0) return ''

  return `${meta.total} ${meta.total === 1 ? 'patrón' : 'patrones'} · mostrando ${meta.from}–${meta.to}`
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

const auth = useAuthStore()

/** The user's goal or the whole catalogue, as on the roadmap; only offered when the goal narrows it. */
const scopeOptions = computed(() => {
  const goal = auth.user?.practice?.goal

  return [
    { value: 'mine', label: goal ? GOAL_SCOPE_LABEL[goal] : 'Mi objetivo' },
    { value: 'all', label: 'Todo el catálogo' },
  ]
})
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Patrones" :subtitle="subtitle" />

    <BaseSegmented
      v-if="store.hasScopeChoice"
      data-tour="patterns-scope"
      plain
      hide-label
      label="Patrones que ves"
      class="sm:w-[22rem] sm:self-start"
      :options="scopeOptions"
      :model-value="store.filters.scope"
      @update:model-value="store.setFilters({ scope: $event === 'all' ? 'all' : 'mine' })"
    />

    <PatternSummaryCards v-if="store.summary" :summary="store.summary" :now="now" />

    <PatternFilters
      v-if="store.status !== 'error'"
      :filters="store.filters"
      @update="store.setFilters($event)"
      @clear="store.clearFilters()"
    />

    <AlertMessage v-if="fieldError" icon="bi-exclamation-triangle-fill">
      <span class="font-semibold">{{ fieldError.field }}:</span> {{ fieldError.message }}
    </AlertMessage>

    <BaseTableSkeleton v-if="showSkeleton" :rows="6" message="Cargando los patrones…" />

    <BaseEmptyState
      v-else-if="store.status === 'error'"
      icon="bi-exclamation-triangle"
      tone="danger"
      title="No pudimos cargar los patrones"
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
      title="Ningún patrón coincide"
      description="Prueba con otro nombre o quita los filtros de tier y repaso."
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
      title="Todavía no hay patrones"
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
      <!-- Both carry the tour target; only the one on screen is ever spotlit. -->
      <PatternCardList data-tour="catalogue" class="md:hidden" :patterns="store.items" :now="now" />
      <PatternsTable data-tour="catalogue" class="max-md:hidden" :patterns="store.items" :now="now">
        <template #footer>
          <BasePagination
            v-if="store.meta"
            :current-page="store.meta.current_page"
            :last-page="store.meta.last_page"
            :from="store.meta.from"
            :to="store.meta.to"
            :total="store.meta.total"
            item-label="patrones"
            :reveal="results"
        @update:page="store.setFilters({ page: $event })"
          />
        </template>
      </PatternsTable>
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
