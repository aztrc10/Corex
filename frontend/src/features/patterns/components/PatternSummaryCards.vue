<script setup lang="ts">
import { computed } from 'vue'

import BaseStatCard from '@/shared/components/data/BaseStatCard.vue'
import { formatAgo, parseApiDate } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import { DESIRED_RETENTION } from '@/shared/utils/memory'
import type { Tone } from '@/shared/utils/tone'
import RetentionBar from '@/features/patterns/components/RetentionBar.vue'
import type { CatalogSummary } from '@/features/patterns/types/patterns'

const props = defineProps<{ summary: CatalogSummary; now: Date }>()

const overdueNote = computed(() => {
  const oldest = parseApiDate(props.summary.oldest_overdue_due)

  return oldest ? `El más antiguo venció ${formatAgo(oldest, props.now)}` : 'Nada pendiente'
})

const weekNote = computed(() => {
  const tomorrow = props.summary.due_tomorrow
  if (tomorrow === 0) return 'Ninguno vence mañana'

  return tomorrow === 1 ? 'Uno vence mañana' : `${tomorrow} vencen mañana`
})

const retentionNote = computed(() => {
  const started = props.summary.started
  if (started === 0) return 'Aún sin patrones iniciados'

  return started === 1
    ? 'Del patrón que ya empezaste'
    : `De los ${started} patrones que ya empezaste`
})

const retention = computed(() => props.summary.average_retention)

/** Below the target but still recoverable with a review soon. */
const FAIR_RETENTION = 0.8

const retentionTone = computed<Tone>(() => {
  const value = retention.value
  if (value === null) return 'default'
  if (value >= DESIRED_RETENTION) return 'success'

  return value >= FAIR_RETENTION ? 'warning' : 'danger'
})
</script>

<template>
  <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <BaseStatCard
      label="Vencidos"
      :value="summary.overdue"
      icon="bi-exclamation-circle"
      :tone="summary.overdue > 0 ? 'danger' : 'success'"
      :unit="summary.overdue === 1 ? 'patrón' : 'patrones'"
      compact
    >
      {{ overdueNote }}
    </BaseStatCard>
    <BaseStatCard
      class="max-lg:hidden"
      label="Próximos 7 días"
      :value="summary.due_this_week"
      icon="bi-calendar-week"
      tone="telemetry"
      :unit="summary.due_this_week === 1 ? 'repaso' : 'repasos'"
      compact
    >
      {{ weekNote }}
    </BaseStatCard>
    <BaseStatCard
      class="max-lg:hidden"
      label="Sin practicar"
      :value="summary.unpracticed"
      icon="bi-circle-dashed"
      :unit="`de ${summary.total}`"
      compact
    >
      Patrones que aún no empiezas
    </BaseStatCard>
    <BaseStatCard
      label="Retención media"
      :value="percent(retention)"
      icon="bi-activity"
      :tone="retentionTone"
      compact
    >
      <span class="flex flex-col gap-2">
        {{ retentionNote }}
        <RetentionBar v-if="retention !== null" :retention="retention" :tone="retentionTone" />
      </span>
    </BaseStatCard>
  </div>
</template>
