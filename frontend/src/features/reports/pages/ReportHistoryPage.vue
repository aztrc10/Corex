<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'
import BasePagination from '@/shared/components/data/BasePagination.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import BaseSelect from '@/shared/components/ui/BaseSelect.vue'
import type { SegmentedOption, SelectOption } from '@/shared/components/ui/types'
import { plural } from '@/shared/utils/format'
import { RESULT_LABEL } from '@/shared/utils/memory'
import ReportCardList from '@/features/reports/components/ReportCardList.vue'
import ReportsTable from '@/features/reports/components/ReportsTable.vue'
import { useReportsStore } from '@/features/reports/stores/reportsStore'
import type { ReportResult } from 'types/memory'

const route = useRoute()
const router = useRouter()
const store = useReportsStore()

onMounted(() => {
  // Coming from a pattern screen, the history starts filtered to that pattern.
  const patternId = Number(route.query.pattern_id)
  if (Number.isInteger(patternId) && patternId > 0) {
    store.setFilters({ pattern_id: patternId })
  } else {
    store.load()
  }
  store.loadPatternOptions()
})

const RESULT_OPTIONS: SelectOption[] = (Object.keys(RESULT_LABEL) as ReportResult[]).map(
  (value) => ({ value, label: RESULT_LABEL[value] }),
)

const ORDER_OPTIONS: SegmentedOption[] = [
  { value: 'latest', label: 'Recientes' },
  { value: 'oldest', label: 'Antiguos' },
]

const patternOptions = computed<SelectOption[]>(() =>
  store.patternOptions.map((pattern) => ({
    value: pattern.id,
    label: `T${pattern.tier} · ${pattern.pattern_name}`,
  })),
)

const summary = computed(() => {
  const meta = store.meta
  if (!meta || meta.total === 0) return ''

  return `${meta.total} ${plural(meta.total, 'intento', 'intentos')} en total · mostrando ${meta.from}–${meta.to}`
})

// A known empty answer stays on screen while the same query reloads; only an unknown one waits.
const showSkeleton = computed(
  () =>
    store.items.length === 0 &&
    (store.status === 'loading' || store.status === 'idle') &&
    !store.isEmpty,
)
const refreshing = computed(() => store.status === 'loading' && store.items.length > 0)

function setPattern(value: string) {
  store.setFilters({ pattern_id: value === '' ? '' : Number(value) })
}

function setResult(value: string) {
  store.setFilters({ result: value as ReportResult | '' })
}

function setOrder(value: string | number | null) {
  store.setFilters({ order: value === 'oldest' ? 'oldest' : 'latest' })
}

function goToCreate() {
  router.push({ name: 'reports.create' })
}
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Historial de intentos" :subtitle="summary">
      <template #actions>
        <BaseButton
          data-tour="report-create"
          icon="bi-plus-lg"
          icon-position="leading"
          @click="goToCreate"
        >
          Registrar intento
        </BaseButton>
      </template>
    </AppPageHeader>

    <BaseFilterBar v-if="store.status !== 'error'" id="report-filters" collapsible>
      <div class="w-full sm:w-38">
        <BaseInput
          id="reports-from"
          type="date"
          label="Desde"
          :model-value="store.filters.from"
          :error="store.fieldErrors.from?.[0]"
          @update:model-value="store.setFilters({ from: $event })"
        />
      </div>
      <div class="w-full sm:w-38">
        <BaseInput
          id="reports-to"
          type="date"
          label="Hasta"
          :model-value="store.filters.to"
          :error="store.fieldErrors.to?.[0]"
          @update:model-value="store.setFilters({ to: $event })"
        />
      </div>
      <div class="w-full sm:w-52">
        <BaseSelect
          id="reports-pattern"
          label="Patrón"
          placeholder="Todos"
          :options="patternOptions"
          :model-value="store.filters.pattern_id"
          @update:model-value="setPattern"
        />
      </div>
      <div class="w-full sm:w-36">
        <BaseSelect
          id="reports-result"
          label="Resultado"
          placeholder="Todos"
          :options="RESULT_OPTIONS"
          :model-value="store.filters.result"
          @update:model-value="setResult"
        />
      </div>
      <div class="w-full sm:w-48">
        <BaseSegmented
          label="Orden"
          :options="ORDER_OPTIONS"
          :model-value="store.filters.order"
          @update:model-value="setOrder"
        />
      </div>
      <template v-if="store.hasFilters" #meta>
        <button
          type="button"
          class="text-primary-accent hover:underline max-sm:touch-target"
          @click="store.clearFilters()"
        >
          Limpiar filtros
        </button>
      </template>
    </BaseFilterBar>

    <BaseTableSkeleton v-if="showSkeleton" :rows="6" message="Cargando tus intentos…" />

    <BaseEmptyState
      v-else-if="store.status === 'error'"
      icon="bi-exclamation-triangle"
      tone="danger"
      title="No pudimos cargar tu historial"
      :description="store.error"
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
      title="Ningún intento coincide"
      description="Prueba a ampliar el rango de fechas o a quitar el filtro de patrón."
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
      data-tour="report-history"
      icon="bi-journal-plus"
      title="Aún no has registrado nada"
      description="Registra tu primer intento y Corex empezará a programar tus repasos."
    >
      <BaseButton icon="bi-plus-lg" icon-position="leading" @click="goToCreate">
        Registrar el primero
      </BaseButton>
    </BaseEmptyState>

    <!-- The radius is declared, not drawn: the tour's ring reads it to wrap the list. -->
    <div
      v-else
      data-tour="report-history"
      class="state-in rounded-lg"
      :aria-busy="refreshing"
      :class="refreshing ? 'opacity-60 transition-opacity' : ''"
    >
      <ReportCardList class="md:hidden" :reports="store.items" />
      <ReportsTable class="max-md:hidden" :reports="store.items">
        <template #footer>
          <BasePagination
            v-if="store.meta"
            :current-page="store.meta.current_page"
            :last-page="store.meta.last_page"
            :from="store.meta.from"
            :to="store.meta.to"
            :total="store.meta.total"
            item-label="reports"
            @update:page="store.setFilters({ page: $event })"
          />
        </template>
      </ReportsTable>
      <BasePagination
        v-if="store.meta && store.meta.last_page > 1"
        class="mt-3 md:hidden"
        :current-page="store.meta.current_page"
        :last-page="store.meta.last_page"
        @update:page="store.setFilters({ page: $event })"
      />
    </div>
  </section>
</template>
