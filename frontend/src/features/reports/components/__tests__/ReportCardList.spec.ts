import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import ReportCardList from '@/features/reports/components/ReportCardList.vue'
import type { ReportItem, ReportProblem } from '@/features/reports/types/reports'

function report(id: number, problem: Partial<ReportProblem>): ReportItem {
  return {
    id,
    result: 'solved',
    review_duration: null,
    created_at: '2026-09-27T21:40:00.000000Z',
    problem: {
      id: null,
      problem_name: `Problema ${id}`,
      slug: null,
      url: null,
      difficulty: null,
      platform: null,
      source: 'catalog',
      ...problem,
    },
    pattern: { id: 1, pattern_name: 'Greedy', slug: 'greedy', tier: 2 },
  }
}

describe('ReportCardList', () => {
  it('marks only the problems that are not in the catalog', () => {
    const wrapper = mount(ReportCardList, {
      props: {
        reports: [
          report(1, { id: 4, slug: 'two-sum', source: 'catalog' }),
          report(2, { source: 'external', platform: 'codeforces' }),
          report(3, { source: 'custom' }),
        ],
      },
      global: { stubs: { RouterLink: { template: '<a><slot /></a>' } } },
    })

    const cards = wrapper.findAll('li')
    expect(cards[0]!.text()).not.toContain('Fuera del catálogo')
    expect(cards[1]!.text()).toContain('Fuera del catálogo')
    expect(cards[2]!.text()).toContain('Fuera del catálogo')
  })
})
