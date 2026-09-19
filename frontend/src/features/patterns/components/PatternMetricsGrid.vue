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
import { dueTone, type Tone } from '@/shared/utils/tone'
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

const metrics = computed(() => {
  const state = props.state
  const lastReview = parseApiDate(state.last_review)
  const due = parseApiDate(state.next_review_due)
  const level = difficultyLevel(state.difficulty)

  return [
    {
      label: 'Recuerdo hoy',
      icon: 'bi-activity',
      value: percent(state.retention),
      note: `Meta ${percent(DESIRED_RETENTION)}`,
      tone: retentionTone(state.retention),
    },
    {
      label: 'Fuerza',
      icon: 'bi-shield-check',
      value: STRENGTH_LABEL[state.strength],
      note:
        state.stability === null ? 'Aún sin medir' : `${state.stability.toFixed(1)} días estable`,
      tone: STRENGTH_TONE[state.strength],
    },
    {
      label: 'Dificultad',
      icon: 'bi-speedometer2',
      value: level ? DIFFICULTY_LABEL[level] : '—',
      note: state.difficulty === null ? 'Aún sin medir' : `${state.difficulty.toFixed(1)} de 10`,
      tone: (level ? DIFFICULTY_TONE[level] : 'default') as Tone,
    },
    {
      label: 'Etapa',
      icon: 'bi-signpost-split',
      value: STAGE[state.state].label,
      note: STAGE[state.state].note,
    },
    {
      label: 'Último repaso',
      icon: 'bi-clock-history',
      value: lastReview ? capitalize(formatAgo(lastReview, props.now)) : '—',
      note: lastReview ? exactDate(lastReview) : 'Aún sin repasos',
      tone: 'telemetry' as Tone,
    },
    {
      label: 'Próximo repaso',
      icon: 'bi-calendar-event',
      value: due ? dueHeadline(due, props.now) : '—',
      note: due ? exactDate(due) : 'Sin programar',
      tone: due
        ? dueTone(due.getTime() < props.now.getTime(), isSameLocalDay(props.now, due))
        : ('default' as Tone),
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
      :icon="metric.icon"
      :value="metric.value"
      :tone="metric.tone"
    >
      {{ metric.note }}
    </BaseStatCard>
  </div>
</template>
