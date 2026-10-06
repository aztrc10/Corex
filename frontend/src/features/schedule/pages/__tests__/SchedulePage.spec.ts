import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { defineComponent, h, type PropType } from 'vue'
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'

import SchedulePage from '@/features/schedule/pages/SchedulePage.vue'
import * as scheduleService from '@/features/schedule/services/scheduleService'
import { useScheduleStore } from '@/features/schedule/stores/scheduleStore'
import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore'
import { ONBOARDING_STEPS } from '@/features/onboarding/steps'
import type { ScheduleReview } from '@/features/schedule/types/schedule'

vi.mock('@/features/schedule/services/scheduleService')

/** FullCalendar does not run in jsdom; the stand-in reports what the page handed it. */
const MonthStub = defineComponent({
  props: { reviews: { type: Array as PropType<ScheduleReview[]>, required: true } },
  setup(props) {
    return () => h('div', { 'data-month': '', 'data-count': props.reviews.length })
  },
})
const Quiet = defineComponent({ render: () => h('div') })

function mountPage() {
  return mount(SchedulePage, {
    global: {
      stubs: {
        RouterLink: RouterLinkStub,
        ScheduleMonth: MonthStub,
        ScheduleSummary: Quiet,
        CalendarToolbar: Quiet,
        DayDetail: Quiet,
        AgendaList: Quiet,
      },
    },
  })
}

function tourOn(stepId: string) {
  useOnboardingStore().$patch({
    active: true,
    stepIndex: ONBOARDING_STEPS.findIndex((step) => step.id === stepId),
  })
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  // A brand-new account: nothing scheduled.
  vi.mocked(scheduleService.get).mockResolvedValue({
    data: { data: { today: '2026-09-24', reviews: [] } },
  } as unknown as Awaited<ReturnType<typeof scheduleService.get>>)
})

describe('SchedulePage — the tour example', () => {
  it('shows the empty state to a new account outside the tour', async () => {
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).toContain('Aún no tienes repasos programados')
    expect(wrapper.find('[data-month]').exists()).toBe(false)
  })

  // An empty schedule renders no grid at all, so without the example the tour would have nothing
  // physical to point at.
  it('renders the real calendar with the example while the tour stands here', async () => {
    tourOn('schedule')
    const wrapper = mountPage()
    await flushPromises()

    expect(wrapper.text()).not.toContain('Aún no tienes repasos programados')
    expect(wrapper.find('[data-month]').attributes('data-count')).toBe('5')
    expect(wrapper.find('[data-tour="schedule-calendar"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Ejemplo')
  })

  it('never writes the example into the store', async () => {
    tourOn('schedule-day')
    mountPage()
    await flushPromises()

    expect(useScheduleStore().reviews).toEqual([])
  })

  it('gives the example back the moment the tour moves on', async () => {
    tourOn('schedule')
    const wrapper = mountPage()
    await flushPromises()

    tourOn('history')
    await flushPromises()

    expect(wrapper.text()).toContain('Aún no tienes repasos programados')
    expect(wrapper.find('[data-month]').exists()).toBe(false)
  })

  // The store outlives the page: coming back reloads it, and the empty answer it already holds must
  // stay on screen meanwhile — never an empty calendar that then turns into the empty state.
  it('keeps the known empty state while a revisit reloads', async () => {
    useScheduleStore().$patch({ status: 'ok', schedule: { today: '2026-09-24', reviews: [] } })
    vi.mocked(scheduleService.get).mockReturnValue(new Promise(() => {}))

    const wrapper = mountPage()
    await flushPromises()

    expect(useScheduleStore().status).toBe('loading')
    expect(wrapper.find('[data-month]').exists()).toBe(false)
    expect(wrapper.text()).toContain('Aún no tienes repasos programados')
  })

  it('does not wait for the API to show the example', () => {
    vi.mocked(scheduleService.get).mockReturnValue(new Promise(() => {}))
    tourOn('schedule')

    const wrapper = mountPage()

    expect(wrapper.find('[data-month]').exists()).toBe(true)
  })
})
