<script setup lang="ts">
import { computed } from 'vue'

import BaseStatCard from '@/shared/components/data/BaseStatCard.vue'
import { formatAgo, formatWeekdayDayMonth } from '@/shared/utils/date'
import { plural } from '@/shared/utils/format'
import type { ScheduleReview } from '@/features/schedule/types/schedule'
import { busiestDay, reviewTime, toDate } from '@/features/schedule/utils/calendar'

const props = defineProps<{
  /** Oldest first. */
  overdue: ScheduleReview[]
  dueToday: ScheduleReview[]
  nextWeek: ScheduleReview[]
  total: number
  today: string
}>()

const overdueNote = computed(() => {
  const oldest = props.overdue[0]

  return oldest
    ? `El más antiguo venció ${formatAgo(toDate(oldest.due_date), toDate(props.today), 'UTC')}`
    : 'Nada pendiente'
})

const todayNote = computed(() => {
  const times = props.dueToday.map(reviewTime).filter(Boolean)
  if (times.length === 0) return 'Nada para hoy'

  return times.length <= 2 ? `A las ${times.join(' y a las ')}` : `Desde las ${times[0]}`
})

const weekNote = computed(() => {
  const busiest = busiestDay(props.nextWeek)
  if (!busiest) return 'Ninguno esta semana'
  const day = formatWeekdayDayMonth(toDate(busiest.date), 'UTC')

  return busiest.count > 1 ? `${busiest.count} de ellos, el ${day}` : `El próximo, el ${day}`
})

const reviewsUnit = (count: number) => plural(count, 'repaso', 'repasos')
</script>

<template>
  <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <BaseStatCard
      compact
      subtle
      label="Vencidos"
      icon="bi-exclamation-circle"
      :tone="overdue.length > 0 ? 'danger' : 'success'"
      :value="overdue.length"
      :unit="reviewsUnit(overdue.length)"
    >
      {{ overdueNote }}
    </BaseStatCard>
    <BaseStatCard
      compact
      subtle
      label="Hoy"
      icon="bi-calendar-event"
      :tone="dueToday.length > 0 ? 'warning' : 'default'"
      :value="dueToday.length"
      :unit="reviewsUnit(dueToday.length)"
    >
      {{ todayNote }}
    </BaseStatCard>
    <BaseStatCard
      compact
      subtle
      label="Próximos 7 días"
      icon="bi-calendar-week"
      tone="telemetry"
      :value="nextWeek.length"
      :unit="reviewsUnit(nextWeek.length)"
    >
      {{ weekNote }}
    </BaseStatCard>
    <BaseStatCard
      compact
      subtle
      label="Programados"
      icon="bi-calendar3"
      :value="total"
      :unit="plural(total, 'patrón', 'patrones')"
    >
      Con repaso programado
    </BaseStatCard>
  </div>
</template>
