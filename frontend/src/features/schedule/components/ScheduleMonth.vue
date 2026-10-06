<script setup lang="ts">
import { computed, ref } from 'vue'
import FullCalendar from '@fullcalendar/vue3'
import type { CalendarOptions } from '@fullcalendar/core'
import esLocale from '@fullcalendar/core/locales/es'
import dayGridPlugin from '@fullcalendar/daygrid'
import interactionPlugin from '@fullcalendar/interaction'

import type { Tone } from '@/shared/utils/tone'
import CalendarPill from '@/features/schedule/components/CalendarPill.vue'
import type { ScheduleReview } from '@/features/schedule/types/schedule'
import { toCalendarEvents } from '@/features/schedule/utils/calendar'

const props = defineProps<{
  reviews: ScheduleReview[]
  /** `YYYY-MM-DD` from the API: the calendar's "today". */
  today: string
  /** Day the user clicked; empty until they pick one with reviews. */
  highlighted: string
  /** Shown on today's cell. */
  overdueCount: number
}>()

const emit = defineEmits<{
  select: [date: string]
  /** First day (`YYYY-MM-DD`) of the month on screen. */
  'update:month': [month: string]
}>()

/** Reviews shown per day before FullCalendar folds the rest into "+N más". */
const PILLS_PER_DAY = 3

const calendar = ref<InstanceType<typeof FullCalendar> | null>(null)

/** Only days with reviews react to a click; the rest are ignored. */
const reviewDays = computed(() => new Set(props.reviews.map((review) => review.due_date)))

// With `timeZone: 'UTC'` every day FullCalendar hands back is a UTC midnight.
const dayOf = (date: Date) => date.toISOString().slice(0, 10)

const options = computed<CalendarOptions>(() => ({
  plugins: [dayGridPlugin, interactionPlugin],
  initialView: 'dayGridMonth',
  locale: esLocale,
  timeZone: 'UTC',
  now: props.today,
  initialDate: props.today,
  firstDay: 1,
  fixedWeekCount: true,
  headerToolbar: false,
  height: 'auto',
  dayMaxEvents: PILLS_PER_DAY,
  events: toCalendarEvents(props.reviews, props.today),
  // Class generators only run when FullCalendar draws a cell, so the (changing) highlight is
  // marked from the reactive day content instead; the reviews on a day do not change on screen.
  dayCellClassNames: (arg) => (reviewDays.value.has(dayOf(arg.date)) ? ['fc-day-has-reviews'] : []),
  // The welcome tour spotlights today's cell. FullCalendar owns that markup, so its mount hook is
  // the one place to label it.
  dayCellDidMount: (arg) => {
    if (arg.isToday) arg.el.setAttribute('data-tour', 'schedule-day')
  },
  dateClick: (arg) => {
    if (reviewDays.value.has(arg.dateStr)) emit('select', arg.dateStr)
  },
  eventClick: (arg) => emit('select', arg.event.startStr),
  datesSet: (arg) => emit('update:month', dayOf(arg.view.currentStart)),
}))

function api() {
  return calendar.value?.getApi()
}

defineExpose({
  prev: () => api()?.prev(),
  next: () => api()?.next(),
  goToday: () => api()?.today(),
})

/** The review and tone `toCalendarEvents` stored on each event. */
function reviewOf(extendedProps: Record<string, unknown>) {
  return extendedProps as { review: ScheduleReview; tone: Tone }
}
</script>

<template>
  <div class="calendar-surface overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
    <FullCalendar ref="calendar" :options="options">
      <template #dayCellContent="arg">
        <span
          class="flex w-full items-center justify-between gap-1"
          :class="{ 'fc-day-picked': dayOf(arg.date) === highlighted }"
        >
          <span
            :class="
              arg.isToday
                ? 'inline-flex h-5 min-w-5 items-center justify-center rounded-full border-[1.5px] border-primary text-primary-accent'
                : ''
            "
          >
            {{ arg.dayNumberText }}
          </span>
          <span
            v-if="arg.isToday && overdueCount > 0"
            class="rounded-sm bg-danger/14 px-1 py-px text-micro font-semibold text-danger max-sm:hidden"
          >
            {{ overdueCount }} {{ overdueCount === 1 ? 'vencido' : 'vencidos' }}
          </span>
        </span>
      </template>

      <template #eventContent="arg">
        <CalendarPill v-bind="reviewOf(arg.event.extendedProps)" />
      </template>
    </FullCalendar>
  </div>
</template>
