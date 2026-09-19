<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { formatDayMonth, formatMonthYear } from '@/shared/utils/date'
import { capitalize, plural } from '@/shared/utils/format'
import AgendaList from '@/features/schedule/components/AgendaList.vue'
import CalendarToolbar from '@/features/schedule/components/CalendarToolbar.vue'
import DayDetail from '@/features/schedule/components/DayDetail.vue'
import ScheduleMonth from '@/features/schedule/components/ScheduleMonth.vue'
import ScheduleSummary from '@/features/schedule/components/ScheduleSummary.vue'
import { useScheduleStore } from '@/features/schedule/stores/scheduleStore'
import type { CalendarView } from '@/features/schedule/types/schedule'
import { isSameMonth, toDate } from '@/features/schedule/utils/calendar'

const store = useScheduleStore()

const view = ref<CalendarView>('month')
/** First day of the month on screen, as FullCalendar reports it. */
const month = ref('')
/** Day the user clicked; only this one is highlighted. Empty until they pick one. */
const picked = ref('')
const monthView = ref<InstanceType<typeof ScheduleMonth> | null>(null)

onMounted(() => store.load())

/** The side panel shows the picked day, or today until the user picks one. */
const detailDate = computed(() => picked.value || store.today)

const monthLabel = computed(() =>
  month.value ? capitalize(formatMonthYear(toDate(month.value), 'UTC')) : '',
)

const subtitle = computed(() => {
  const overdue = store.overdue.length
  if (overdue > 0) {
    return `Tienes ${overdue} ${plural(overdue, 'repaso vencido', 'repasos vencidos')}.`
  }
  const dueToday = store.dueToday.length
  if (dueToday > 0) return `${dueToday} ${plural(dueToday, 'repaso', 'repasos')} para hoy.`
  const next = store.reviews[0]

  return next ? `Al día. Próximo repaso el ${formatDayMonth(toDate(next.due_date), 'UTC')}.` : ''
})

const detailReviews = computed(() => store.byDate.get(detailDate.value) ?? [])

const monthHasReviews = computed(() =>
  store.reviews.some((review) => isSameMonth(review.due_date, month.value)),
)

const showSkeleton = computed(() => !store.schedule && store.status !== 'error')

function goToday() {
  monthView.value?.goToday()
  picked.value = ''
}
</script>

<template>
  <section class="flex flex-col gap-3.5">
    <AppPageHeader title="Calendario" :subtitle="subtitle" />

    <div v-if="showSkeleton" role="status" aria-live="polite" class="flex flex-col gap-3.5">
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <BaseSkeleton v-for="card in 4" :key="card" height="5.5rem" rounded="md" />
      </div>
      <BaseSkeleton height="28rem" rounded="md" />
      <span class="sr-only">Cargando tus repasos…</span>
    </div>

    <BaseEmptyState
      v-else-if="store.status === 'error'"
      icon="bi-exclamation-triangle"
      tone="danger"
      title="No pudimos cargar tu calendario"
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
      v-else-if="store.isEmpty"
      icon="bi-calendar3"
      title="Aún no tienes repasos programados"
      description="Cuando practiques un patrón, aquí verás cuándo repasarlo."
    />

    <template v-else>
      <ScheduleSummary
        :overdue="store.overdue"
        :due-today="store.dueToday"
        :next-week="store.nextWeek"
        :total="store.reviews.length"
        :today="store.today"
      />

      <CalendarToolbar
        v-model:view="view"
        :month-label="monthLabel"
        @prev="monthView?.prev()"
        @next="monthView?.next()"
        @today="goToday"
      />

      <div v-if="view === 'month'" class="grid items-start gap-3.5 lg:grid-cols-[1fr_18.75rem]">
        <div class="flex min-w-0 flex-col gap-2">
          <ScheduleMonth
            ref="monthView"
            :reviews="store.reviews"
            :today="store.today"
            :highlighted="picked"
            :overdue-count="store.overdue.length"
            @select="picked = $event"
            @update:month="month = $event"
          />
          <p
            v-if="month && !monthHasReviews"
            class="flex items-center gap-1.75 text-[0.71875rem] text-on-surface-variant"
          >
            <i class="bi bi-calendar3" aria-hidden="true" />
            Sin repasos este mes
          </p>
        </div>
        <DayDetail :date="detailDate" :reviews="detailReviews" />
      </div>

      <AgendaList v-else :reviews="store.reviews" :today="store.today" />
    </template>
  </section>
</template>
