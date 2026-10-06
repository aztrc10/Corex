import { describe, expect, it } from 'vitest'
import { mount, RouterLinkStub } from '@vue/test-utils'

import ReviewQueueCard from '@/features/review/components/ReviewQueueCard.vue'
import ReviewQueueProgress from '@/features/review/components/ReviewQueueProgress.vue'
import type { ReviewQueueItem } from '@/features/review/types/review'

function item(state: ReviewQueueItem['state']['state'], retention: number): ReviewQueueItem {
  return {
    pattern: { id: 1, pattern_name: 'Two Pointers', slug: 'two-pointers', tier: 1 },
    state: {
      state,
      stability: 2.3,
      difficulty: 5,
      retention,
      strength: 'building',
      last_review: '2026-10-04T10:00:00.000000Z',
      next_review_due: '2026-10-05T10:00:00.000000Z',
    },
    due_date: '2026-10-05',
    is_overdue: false,
    suggested_problem: null,
  }
}

function mountCard(entry: ReviewQueueItem) {
  return mount(ReviewQueueCard, {
    props: { item: entry },
    global: { stubs: { RouterLink: RouterLinkStub } },
  })
}

describe('ReviewQueueCard', () => {
  // A learning pattern can read 100% and still be due: the number would argue against reviewing.
  it('explains a learning step instead of showing a full recall', () => {
    const wrapper = mountCard(item('learning', 1))

    expect(wrapper.text()).toContain('Primeros repasos')
    expect(wrapper.text()).not.toContain('Recuerdo hoy')
  })

  it('shows the recall once the pattern is in spaced review', () => {
    const wrapper = mountCard(item('review', 0.84))

    expect(wrapper.text()).toContain('Recuerdo hoy')
    expect(wrapper.text()).toContain('84%')
  })
})

describe('ReviewQueueProgress', () => {
  it('fills with the finished steps, so it starts empty', () => {
    const bar = mount(ReviewQueueProgress, { props: { done: 0, total: 3 } })

    expect(bar.get('[role="progressbar"]').attributes('aria-valuenow')).toBe('0')
    expect(bar.get('.meter-fill').attributes('style')).toContain('width: 0%')
    expect(bar.text()).toContain('Paso 1 de 3')
  })
})
