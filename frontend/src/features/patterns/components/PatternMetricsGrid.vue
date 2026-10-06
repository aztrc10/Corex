<script setup lang="ts">
import { computed } from 'vue'

import BaseStatCard from '@/shared/components/data/BaseStatCard.vue'
import {
  formatAgo,
  formatDayMonth,
  formatTime,
  isSameLocalDay,
  parseApiDate,
} from '@/shared/utils/date'
import { capitalize, percent } from '@/shared/utils/format'
import {
  DESIRED_RETENTION,
  DIFFICULTY_LABEL,
  DIFFICULTY_TONE,
  difficultyLevel,
  retentionTone,
  STRENGTH_LABEL,
  STRENGTH_TONE,
} from '@/shared/utils/memory'
import { asStateTone, dueTone, type StateTone } from '@/shared/utils/tone'
import { dueHeadline } from '@/features/patterns/utils/due'
import type { PatternState, PatternStateName } from 'types/memory'

const props = defineProps<{ state: PatternState; now: Date }>()

/** The FSRS state in plain words. */
const STAGE: Record<PatternStateName, { label: string; note: string }> = {
  learning: { label: 'Aprendiendo', note: 'Primeros intentos' },
  review: { label: 'En repaso', note: 'Repasos espaciados' },
  relearning: { label: 'Reaprendiendo', note: 'Tras un fallo' },
}

const exactDate = (date: Date) => `${formatDayMonth(date)}, ${formatTime(date)}`

type Metric = { label: string; value: string; note: string; tone?: StateTone }

const metrics = computed<Metric[]>(() => {
  const state = props.state
  const lastReview = parseApiDate(state.last_review)
  const due = parseApiDate(state.next_review_due)
  const level = difficultyLevel(state.difficulty)

  return [
    {
      label: 'Recuerdo hoy',
      value: percent(state.retention),
      note: `Meta ${percent(DESIRED_RETENTION)}`,
      tone: retentionTone(state.retention),
    },
    {
      label: 'Fuerza',
      value: STRENGTH_LABEL[state.strength],
      note:
        state.stability === null ? 'Aún sin medir' : `${state.stability.toFixed(1)} días estable`,
      tone: STRENGTH_TONE[state.strength],
    },
    {
      label: 'Dificultad',
      value: level ? DIFFICULTY_LABEL[level] : '—',
      note: state.difficulty === null ? 'Aún sin medir' : `${state.difficulty.toFixed(1)} de 10`,
      tone: level ? DIFFICULTY_TONE[level] : 'default',
    },
    {
      label: 'Etapa',
      value: STAGE[state.state].label,
      note: STAGE[state.state].note,
    },
    {
      label: 'Último repaso',
      value: lastReview ? capitalize(formatAgo(lastReview, props.now)) : '—',
      note: lastReview ? exactDate(lastReview) : 'Aún sin repasos',
    },
    {
      label: 'Próximo repaso',
      value: due ? dueHeadline(due, props.now) : '—',
      note: due ? exactDate(due) : 'Sin programar',
      tone: due
        ? asStateTone(dueTone(due.getTime() < props.now.getTime(), isSameLocalDay(props.now, due)))
        : 'default',
    },
  ]
})
</script>

<template>
  <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
    <BaseStatCard
      v-for="metric in metrics"
      :key="metric.label"
      compact
      subtle
      :label="metric.label"
      :value="metric.value"
      :tone="metric.tone"
    >
      {{ metric.note }}
    </BaseStatCard>
  </div>
</template>
