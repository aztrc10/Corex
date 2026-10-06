<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import { valueAt } from '@/shared/components/charts/series'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import PatternAttemptsList from '@/features/patterns/components/PatternAttemptsList.vue'
import PatternHeader from '@/features/patterns/components/PatternHeader.vue'
import PatternLoadFailure from '@/features/patterns/components/PatternLoadFailure.vue'
import PatternMetricsGrid from '@/features/patterns/components/PatternMetricsGrid.vue'
import PatternProblemsCard from '@/features/patterns/components/PatternProblemsCard.vue'
import RetentionCurveCard from '@/features/patterns/components/RetentionCurveCard.vue'
import { usePatternDetailStore } from '@/features/patterns/stores/patternDetailStore'
import { curvePoints } from '@/features/patterns/utils/progress'

const props = defineProps<{ pattern: string }>()

const store = usePatternDetailStore()
const now = ref(new Date())

// Immediate: the previous pattern never flashes before the new one starts loading.
watch(
  () => props.pattern,
  (pattern) => {
    now.value = new Date()
    store.load(pattern)
  },
  { immediate: true },
)

const curveSummary = computed(() => {
  const points = curvePoints(store.progress?.curve ?? null)
  const due = parseApiDate(store.memory?.next_review_due)
  const retention = store.memory?.retention ?? null
  if (points.length < 2 || retention === null) return ''

  const today = `Hoy recuerdas el ${percent(retention)}.`
  if (!due || due.getTime() < now.value.getTime()) {
    return `${today} El repaso ya venció: repásalo para volver a subir.`
  }

  const atDue = valueAt(points, due.getTime())
  const verdict =
    Math.round(atDue * 100) === Math.round(store.target * 100)
      ? 'justo en la meta'
      : atDue > store.target
        ? 'por encima de la meta'
        : 'por debajo de la meta'

  return `${today} Llegarás al repaso del ${formatDayMonth(due)} con ${percent(atDue)}, ${verdict}.`
})

const historyTo = computed(() => ({
  name: 'reports',
  query: store.detail ? { pattern_id: String(store.detail.id) } : {},
}))
</script>

<template>
  <div
    v-if="!store.isLoaded(pattern) && store.status !== 'error'"
    role="status"
    aria-live="polite"
    class="loading-in flex flex-col gap-4"
  >
    <BaseSkeleton width="14rem" height="1.5rem" rounded="md" />
    <BaseSkeleton height="5rem" rounded="md" />
    <BaseSkeleton height="12rem" rounded="md" />
    <span class="sr-only">Cargando el patrón…</span>
  </div>

  <PatternLoadFailure
    v-else-if="!store.detail || !store.progress"
    :not-found="store.notFound"
    title="No pudimos cargar este patrón"
    :description="store.error"
    @retry="store.load(pattern)"
  />

  <section v-else class="state-in flex flex-col gap-4" :aria-busy="store.status === 'loading'">
    <PatternHeader
      :name="store.detail.pattern_name"
      :tier="store.detail.tier"
      back-label="Patrones"
      :back-to="{ name: 'patterns' }"
    >
      <template v-if="store.memory">
        <MemoryStateBadge :state="store.memory.state" />
        <StrengthBadge :strength="store.memory.strength" />
      </template>
      <span v-else>Aún no lo practicas</span>
      <template #actions>
        <RouterLink
          :to="{ name: 'patterns.progress', params: { pattern } }"
          class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-md border border-hairline bg-surface px-4 text-ui text-on-surface-variant transition hover:border-hairline-hover hover:text-on-surface active:bg-surface-2 sm:h-9 sm:w-auto sm:justify-start"
        >
          <i class="bi bi-activity text-xs" aria-hidden="true" />
          Ver progreso
        </RouterLink>
      </template>
    </PatternHeader>

    <div class="grid items-start gap-5 lg:grid-cols-[1fr_20.625rem]">
      <div class="flex min-w-0 flex-col gap-4">
        <div class="flex flex-col gap-3 rounded-lg border border-hairline bg-surface card-depth px-4 py-4">
          <p class="text-ui leading-relaxed text-pretty text-on-surface-variant">
            {{ store.detail.description || 'Sin descripción.' }}
          </p>
          <div class="flex flex-wrap items-center gap-3 border-t border-hairline pt-3">
            <span class="field-label">Prerrequisitos</span>
            <RouterLink
              v-for="prerequisite in store.detail.prerequisites"
              :key="prerequisite.id"
              :to="{ name: 'patterns.show', params: { pattern: prerequisite.slug } }"
              class="touch-target focus-ring inline-flex items-center gap-2 rounded-lg border border-hairline py-1 pr-3 pl-1 text-xs text-primary-accent transition-[border-color,background-color] duration-150 hover:border-hairline-hover hover:bg-on-surface/5"
            >
              <TierChip :tier="prerequisite.tier" />
              {{ prerequisite.pattern_name }}
            </RouterLink>
            <span
              v-if="store.detail.prerequisites.length === 0"
              class="text-xs text-on-surface-variant"
            >
              No tiene prerrequisitos
            </span>
          </div>
        </div>

        <PatternMetricsGrid v-if="store.memory" :state="store.memory" :now="now" />
        <BaseEmptyState
          v-else
          icon="bi-hourglass"
          title="Sin práctica todavía"
          description="Cuando registres un intento de este patrón, aquí verás tu memoria."
        />

        <RetentionCurveCard
          title="Curva de retención"
          :caption="`Desde el último repaso · meta ${percent(store.target)}`"
          :curve="store.progress.curve"
          :state="store.memory"
          :pattern-name="store.detail.pattern_name"
          :now="now"
          :summary="curveSummary"
        />

        <PatternProblemsCard data-tour="pattern-detail" :problems="store.detail.problems" />
      </div>

      <PatternAttemptsList
        variant="recent"
        :attempts="store.attempts"
        :total="store.attemptsTotal"
        :status="store.attemptsStatus"
        :error="store.attemptsError"
        :history-to="historyTo"
        @retry="store.loadAttempts(store.detail.id)"
      />
    </div>
  </section>
</template>
