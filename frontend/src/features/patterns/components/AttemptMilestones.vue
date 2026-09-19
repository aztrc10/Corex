<script setup lang="ts">
import { computed } from 'vue'

import BaseStatCard from '@/shared/components/data/BaseStatCard.vue'
import { formatAgo, formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { capitalize } from '@/shared/utils/format'
import type { AttemptStats } from '@/features/patterns/types/patterns'

const props = defineProps<{ attempts: AttemptStats; now: Date }>()

function milestone(iso: string | null) {
  const date = parseApiDate(iso)

  return date
    ? { value: formatDayMonth(date), note: capitalize(formatAgo(date, props.now)) }
    : { value: '—', note: 'Sin intentos' }
}

const tiles = computed(() => {
  const lastFailed = parseApiDate(props.attempts.last_failed_at)
  const streak = props.attempts.streak_without_failures

  return [
    {
      label: 'Intentos totales',
      icon: 'bi-journal-check',
      value: String(props.attempts.total),
      note: 'En este patrón',
      tone: 'telemetry' as const,
    },
    {
      label: 'Racha sin fallos',
      icon: 'bi-fire',
      value: String(streak),
      unit: streak === 1 ? 'intento' : 'intentos',
      note: lastFailed
        ? `Seguidos desde el fallo del ${formatDayMonth(lastFailed)}`
        : 'Nunca has fallado este patrón',
      tone: 'success' as const,
    },
    {
      label: 'Primer intento',
      icon: 'bi-flag',
      tone: 'telemetry' as const,
      ...milestone(props.attempts.first_at),
    },
    {
      label: 'Último intento',
      icon: 'bi-clock-history',
      tone: 'telemetry' as const,
      ...milestone(props.attempts.last_at),
    },
  ]
})
</script>

<template>
  <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
    <BaseStatCard
      v-for="tile in tiles"
      :key="tile.label"
      compact
      subtle
      :label="tile.label"
      :icon="tile.icon"
      :value="tile.value"
      :unit="tile.unit"
      :tone="tile.tone"
    >
      {{ tile.note }}
    </BaseStatCard>
  </div>
</template>
