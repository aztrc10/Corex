import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, shallowMount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

import * as problemService from '@/features/problems/services/problemService'
import ReportFeedbackCard from '@/features/reports/components/ReportFeedbackCard.vue'
import { useReportFormStore } from '@/features/reports/stores/reportFormStore'
import type { ReportFeedback } from '@/features/reports/types/reports'
import ReviewQueuePage from '@/features/review/pages/ReviewQueuePage.vue'
import * as reviewService from '@/features/review/services/reviewService'
import { useReviewStore } from '@/features/review/stores/reviewStore'
import type { ReviewQueueItem } from '@/features/review/types/review'
import type { PatternSummary } from 'types/memory'

vi.mock('@/features/problems/services/problemService')
vi.mock('@/features/reports/services/reportService')
vi.mock('@/features/review/services/reviewService')

function pattern(id: number): PatternSummary {
  return { id, pattern_name: `Pattern ${id}`, slug: `p-${id}`, tier: 1 }
}

function item(patternId: number): ReviewQueueItem {
  return {
    pattern: pattern(patternId),
    state: {
      state: 'review',
      stability: 5,
      difficulty: 5,
      retention: 0.8,
      strength: 'fragile',
      last_review: '2026-09-20T10:00:00.000000Z',
      next_review_due: '2026-09-22T10:00:00.000000Z',
    },
    due_date: '2026-09-22',
    is_overdue: true,
    suggested_problem: null,
  }
}

/** The page after an attempt was recorded under `patternId` on the first step. */
async function afterReportUnder(patternId: number) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/', component: { template: '<div />' } }],
  })
  const wrapper = shallowMount(ReviewQueuePage, { global: { plugins: [router] } })
  await flushPromises()
  useReportFormStore().feedback = { pattern: pattern(patternId) } as ReportFeedback
  await flushPromises()

  return wrapper
}

describe('ReviewQueuePage', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
    vi.mocked(reviewService.get).mockResolvedValue({
      data: { data: { today: '2026-09-22', horizon_hours: 12, items: [item(1), item(2)] } },
    } as Awaited<ReturnType<typeof reviewService.get>>)
    vi.mocked(problemService.listPatterns).mockResolvedValue({
      data: { data: [] },
    } as unknown as Awaited<ReturnType<typeof problemService.listPatterns>>)
  })

  it('counts the step as reviewed when the attempt went under its pattern', async () => {
    const wrapper = await afterReportUnder(1)

    wrapper.getComponent(ReportFeedbackCard).vm.$emit('next')

    expect(useReviewStore().completed).toEqual([1])
    expect(useReviewStore().current?.pattern.id).toBe(2)
  })

  it('offers the next step mid-run and the end of the run on the last step', async () => {
    const wrapper = await afterReportUnder(1)

    expect(wrapper.getComponent(ReportFeedbackCard).props('continueWith')).toBe('next')

    wrapper.getComponent(ReportFeedbackCard).vm.$emit('next')
    useReportFormStore().feedback = { pattern: pattern(2) } as ReportFeedback
    await flushPromises()

    expect(wrapper.getComponent(ReportFeedbackCard).props('continueWith')).toBe('finish')
  })

  // The form lets go of the step's pattern for a catalog problem that does not have it.
  it('does not count the step when the attempt went under another pattern', async () => {
    const wrapper = await afterReportUnder(99)

    wrapper.getComponent(ReportFeedbackCard).vm.$emit('next')

    expect(useReviewStore().completed).toEqual([])
    expect(useReviewStore().current?.pattern.id).toBe(2)
  })
})
