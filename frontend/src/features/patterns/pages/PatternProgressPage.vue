<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import { formatDayMonthTime } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import AttemptMilestones from '@/features/patterns/components/AttemptMilestones.vue'
import AttemptStatsPanel from '@/features/patterns/components/AttemptStatsPanel.vue'
import PatternAttemptsList from '@/features/patterns/components/PatternAttemptsList.vue'
import PatternHeader from '@/features/patterns/components/PatternHeader.vue'
import PatternLoadFailure from '@/features/patterns/components/PatternLoadFailure.vue'
import PatternSectionTabs from '@/features/patterns/components/PatternSectionTabs.vue'
import ProgressKpis from '@/features/patterns/components/ProgressKpis.vue'
import RetentionCurveCard from '@/features/patterns/components/RetentionCurveCard.vue'
import { usePatternDetailStore } from '@/features/patterns/stores/patternDetailStore'
import { useTourDemo } from '@/features/onboarding/composables/useTourDemo'
import { progressDemo } from '@/features/onboarding/demo/progressDemo'

const props = defineProps<{ pattern: string }>()

const store = usePatternDetailStore()
const now = ref(new Date())

watch(
  () => props.pattern,
  (pattern) => {
    now.value = new Date()
    store.load(pattern)
  },
  { immediate: true },
)

// The welcome tour explains the forgetting projection, which a new account cannot have yet. While
// it stands here the page draws an example of that one card instead of the empty state.
const demo = useTourDemo('progress')
const example = computed(() => (demo.value ? progressDemo(now.value) : null))

const projectionSummary = computed(() => {
  const projection = store.progress?.projection

  return projection
    ? `Si no repasas, en ${projection.days} días estarás en ${percent(projection.retention)}.`
    : ''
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
    <div class="grid gap-3 md:grid-cols-2">
      <BaseSkeleton v-for="index in 4" :key="index" height="7rem" rounded="md" />
    </div>
    <BaseSkeleton height="13rem" rounded="md" />
    <span class="sr-only">Calculando tu progreso…</span>
  </div>

  <PatternLoadFailure
    v-else-if="!store.progress"
    :not-found="store.notFound"
    title="No pudimos calcular tu progreso"
    description="El servicio no respondió. No se ha perdido ningún dato."
    @retry="store.load(pattern)"
  />

  <section v-else class="state-in flex flex-col gap-4" :aria-busy="store.status === 'loading'">
    <PatternHeader
      :name="store.progress.pattern.pattern_name"
      :tier="store.progress.pattern.tier"
      back-label="Detalle del patrón"
      :back-to="{ name: 'patterns.show', params: { pattern } }"
    >
      <span>
        Análisis de memoria a
        <span class="tabular font-mono">{{ formatDayMonthTime(now) }}</span>
      </span>
      <template #actions>
        <PatternSectionTabs :pattern="pattern" />
      </template>
    </PatternHeader>

    <RetentionCurveCard
      v-if="example"
      data-tour="pattern-progress"
      variant="projection"
      title="Proyección de olvido"
      caption="Hasta 2× el intervalo programado"
      :curve="example.curve"
      :state="example.state"
      :pattern-name="store.progress.pattern.pattern_name"
      :now="now"
    >
      <template #badge><BaseBadge>Ejemplo</BaseBadge></template>
    </RetentionCurveCard>

    <BaseEmptyState
      v-else-if="!store.memory"
      icon="bi-activity"
      title="Todavía no hay progreso que analizar"
      description="Cuando registres un intento de este patrón, aquí verás cómo evoluciona tu memoria."
    />

    <template v-else>
      <ProgressKpis
        :state="store.memory"
        :levels="store.progress.strength_levels"
        :target="store.target"
        :now="now"
      />

      <RetentionCurveCard
        data-tour="pattern-progress"
        variant="projection"
        title="Proyección de olvido"
        caption="Hasta 2× el intervalo programado"
        :curve="store.progress.curve"
        :state="store.memory"
        :pattern-name="store.progress.pattern.pattern_name"
        :now="now"
        :summary="projectionSummary"
      />

      <AttemptMilestones :attempts="store.progress.attempts" :now="now" />

      <div class="grid items-stretch gap-3 lg:grid-cols-2">
        <PatternAttemptsList
          class="h-full"
          variant="timeline"
          :attempts="store.attempts"
          :total="store.attemptsTotal"
          :status="store.attemptsStatus"
          :error="store.attemptsError"
          :history-to="historyTo"
          @retry="store.loadAttempts(store.progress.pattern.id)"
        />
        <AttemptStatsPanel class="h-full" :attempts="store.progress.attempts" />
      </div>
    </template>
  </section>
</template>
