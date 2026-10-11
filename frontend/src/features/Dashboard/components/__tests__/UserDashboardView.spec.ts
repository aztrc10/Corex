import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'

import UserDashboardView from '@/features/Dashboard/components/UserDashboardView.vue'
import { useDashboardStore } from '@/features/Dashboard/stores/dashboardStore'
import type { UserOverview } from '@/features/Dashboard/types/dashboard'

const NOW = '2026-09-15T12:00:00.000Z'

function overviewWith(overrides: Partial<UserOverview> = {}): UserOverview {
  return {
    metrics: {
      total_reports: 0,
      reports_last_7_days: 0,
      solved_without_hint: 0,
      average_review_duration_ms: null,
    },
    strength_breakdown: { building: 0, fragile: 0, growing: 0, solid: 0 },
    reviews: { pending: 0, overdue: 0, due_this_week: 0 },
    result_breakdown: { easy_solved: 0, solved: 0, hinted: 0, failed: 0 },
    activity: [],
    review_queue: [],
    last_practiced: null,
    last_report: null,
    rating_check: [],
    ...overrides,
  }
}

function mountWith(overview: UserOverview) {
  const store = useDashboardStore()
  store.userOverview = overview
  vi.spyOn(store, 'fetchUserOverview').mockResolvedValue()

  return mount(UserDashboardView, {
    global: {
      stubs: { RouterLink: RouterLinkStub, BaseLineChart: true, BaseBarChart: true },
    },
  })
}

describe('UserDashboardView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('leaves the metrics out for a new account, so the empty state speaks alone', async () => {
    const wrapper = mountWith(overviewWith())
    await flushPromises()

    expect(wrapper.text()).toContain('Registra tu primer intento')
    expect(wrapper.text()).not.toContain('Repasos pendientes')
  })

  it('leads the metrics with the pending reviews and offers the review once', async () => {
    const wrapper = mountWith(
      overviewWith({
        metrics: {
          total_reports: 3,
          reports_last_7_days: 3,
          solved_without_hint: 2,
          average_review_duration_ms: 60_000,
        },
        reviews: { pending: 1, overdue: 0, due_this_week: 1 },
        review_queue: [
          {
            pattern: { id: 1, pattern_name: 'Two Pointers', slug: 'two-pointers', tier: 1 },
            next_review_due: NOW,
            retention: 0.88,
          },
        ],
      }),
    )
    await flushPromises()

    expect(wrapper.text()).toContain('Repasos pendientes')
    expect(wrapper.text().match(/Empezar repaso/g)).toHaveLength(1)
  })
})
