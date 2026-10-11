import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/Dashboard/services/dashboardService', () => ({
  dashboardService: {
    getAdminOverview: vi.fn<AnyMockFn>(),
    getUserOverview: vi.fn<AnyMockFn>(),
  },
}))

import { dashboardService } from '@/features/Dashboard/services/dashboardService'
import { useDashboardStore } from '@/features/Dashboard/stores/dashboardStore'
import type { UserOverview } from '@/features/Dashboard/types/dashboard'

type AnyMock = Mock<AnyMockFn>

const getAdminOverview = dashboardService.getAdminOverview as unknown as AnyMock
const getUserOverview = dashboardService.getUserOverview as unknown as AnyMock

const forbidden = {
  response: { status: 403, data: { detail: 'No tienes permisos para acceder a este recurso.' } },
}

describe('dashboardStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('unwraps the admin overview envelope', async () => {
    getAdminOverview.mockResolvedValue({
      data: { data: { active_users: 3, actual_patterns: 19, actual_problems: 45 } },
    })
    const store = useDashboardStore()

    await store.fetchAdminOverview()

    expect(store.adminOverview?.actual_problems).toBe(45)
    expect(store.error).toBe('')
    expect(store.loadingOverview).toBe(false)
  })

  it('keeps the API message when the admin overview fails', async () => {
    getAdminOverview.mockRejectedValue(forbidden)
    const store = useDashboardStore()

    await store.fetchAdminOverview()

    expect(store.adminOverview).toBeNull()
    expect(store.error).toBe('No tienes permisos para acceder a este recurso.')
  })

  it('unwraps the user overview with its real shape', async () => {
    const overview: UserOverview = {
      metrics: {
        total_reports: 1,
        reports_last_7_days: 1,
        solved_without_hint: 1,
        average_review_duration_ms: 401000,
      },
      strength_breakdown: { building: 0, fragile: 1, growing: 0, solid: 0 },
      reviews: { pending: 0, overdue: 0, due_this_week: 1 },
      result_breakdown: { easy_solved: 0, solved: 1, hinted: 0, failed: 0 },
      activity: [{ date: '2026-09-14', count: 1 }],
      review_queue: [],
      last_practiced: null,
      last_report: null,
      rating_check: [],
    }
    getUserOverview.mockResolvedValue({ data: { data: overview } })
    const store = useDashboardStore()

    await store.fetchUserOverview()

    expect(store.userOverview?.metrics.total_reports).toBe(1)
    expect(store.userOverview?.strength_breakdown.fragile).toBe(1)
    expect(store.userOverview?.last_practiced).toBeNull()
  })

  it('keeps the API message when the user overview fails', async () => {
    getUserOverview.mockRejectedValue(forbidden)
    const store = useDashboardStore()

    await store.fetchUserOverview()

    expect(store.userOverview).toBeNull()
    expect(store.error).toBe('No tienes permisos para acceder a este recurso.')
  })
})
