<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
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
import { isSameMonth, splitSchedule, toDate } from '@/features/schedule/utils/calendar'
import { useTourDemo } from '@/features/onboarding/composables/useTourDemo'
import { localDay, scheduleDemo } from '@/features/onboarding/demo/scheduleDemo'

const store = useScheduleStore()
// While the welcome tour stands on this page it shows an example, because a new account has no
// reviews and an empty calendar renders no grid to point at. The example is only ever read here —
// never written to the store — so leaving the step brings the real (empty) schedule straight back.
const demo = useTourDemo('schedule')
const example = computed(() => (demo.value ? scheduleDemo(store.today || localDay()) : null))

const today = computed(() => example.value?.today ?? store.today)
const reviews = computed(() => example.value?.reviews ?? store.reviews)
const split = computed(() => splitSchedule(reviews.value, today.value))

const view = ref<CalendarView>('month')
/** First day of the month on screen, as FullCalendar reports it. */
const month = ref('')
/** Day the user clicked; only this one is highlighted. Empty until they pick one. */
const picked = ref('')
const monthView = ref<InstanceType<typeof ScheduleMonth> | null>(null)

onMounted(() => store.load())

/** The side panel shows the picked day, or today until the user picks one. */
const detailDate = computed(() => picked.value || today.value)

const monthLabel = computed(() =>
  month.value ? capitalize(formatMonthYear(toDate(month.value), 'UTC')) : '',
)

const subtitle = computed(() => {
  const overdue = split.value.overdue.length
  if (overdue > 0) {
    return `Tienes ${overdue} ${plural(overdue, 'repaso vencido', 'repasos vencidos')}.`
  }
  const dueToday = split.value.dueToday.length
  if (dueToday > 0) return `${dueToday} ${plural(dueToday, 'repaso', 'repasos')} para hoy.`
  const next = reviews.value[0]

  return next ? `Al día. Próximo repaso el ${formatDayMonth(toDate(next.due_date), 'UTC')}.` : ''
})

const detailReviews = computed(() => split.value.byDate.get(detailDate.value) ?? [])

const monthHasReviews = computed(() =>
  reviews.value.some((review) => isSameMonth(review.due_date, month.value)),
)

const showSkeleton = computed(() => !example.value && !store.schedule && store.status !== 'error')
const showError = computed(() => !example.value && store.status === 'error')
const showEmpty = computed(() => !example.value && store.isEmpty)

function goToday() {
  monthView.value?.goToday()
  picked.value = ''
}
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Calendario" :subtitle="subtitle" />

    <div
      v-if="showSkeleton"
      role="status"
      aria-live="polite"
      class="loading-in flex flex-col gap-4"
    >
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <BaseSkeleton v-for="card in 4" :key="card" height="5.5rem" rounded="md" />
      </div>
      <BaseSkeleton height="28rem" rounded="md" />
      <span class="sr-only">Cargando tus repasos…</span>
    </div>

    <BaseEmptyState
      v-else-if="showError"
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
      v-else-if="showEmpty"
      icon="bi-calendar3"
      title="Aún no tienes repasos programados"
      description="Registra un intento y aquí verás cuándo repasar cada patrón."
    >
      <BaseButton
        size="sm"
        icon="bi-journal-text"
        icon-position="leading"
        :to="{ name: 'reports.create' }"
      >
        Registrar intento
      </BaseButton>
    </BaseEmptyState>

    <div v-else class="state-in flex flex-col gap-4">
      <ScheduleSummary
        :overdue="split.overdue"
        :due-today="split.dueToday"
        :next-week="split.nextWeek"
        :total="reviews.length"
        :today="today"
      />

      <CalendarToolbar
        v-model:view="view"
        :month-label="monthLabel"
        @prev="monthView?.prev()"
        @next="monthView?.next()"
        @today="goToday"
      />

      <div v-if="view === 'month'" class="grid items-start gap-4 lg:grid-cols-[1fr_18.75rem]">
        <!-- The radius is declared, not drawn: the tour's ring reads it to wrap the calendar
             concentrically. -->
        <div data-tour="schedule-calendar" class="flex min-w-0 flex-col gap-2 rounded-lg">
          <BaseBadge v-if="example" class="self-start">Ejemplo</BaseBadge>
          <ScheduleMonth
            ref="monthView"
            :reviews="reviews"
            :today="today"
            :highlighted="picked"
            :overdue-count="split.overdue.length"
            @select="picked = $event"
            @update:month="month = $event"
          />
          <p
            v-if="month && !monthHasReviews"
            class="flex items-center gap-2 text-xs text-on-surface-variant"
          >
            <i class="bi bi-calendar3" aria-hidden="true" />
            Sin repasos este mes
          </p>
        </div>
        <DayDetail :date="detailDate" :reviews="detailReviews" />
      </div>

      <AgendaList v-else :reviews="reviews" :today="today" />
    </div>
  </section>
</template>
