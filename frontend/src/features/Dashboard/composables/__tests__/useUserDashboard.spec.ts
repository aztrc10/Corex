import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

import { useUserDashboard } from '@/features/Dashboard/composables/useUserDashboard'
import { useDashboardStore } from '@/features/Dashboard/stores/dashboardStore'
import type {
  LastPracticed,
  ReviewQueueItem,
  UserOverview,
} from '@/features/Dashboard/types/dashboard'

// Noon UTC keeps "today" and calendar-day counts identical in every time zone.
const NOW = '2026-09-15T12:00:00.000Z'
const MINUTE_MS = 60_000
const DAY_MS = 86_400_000

function at(offsetMs: number): string {
  return new Date(Date.parse(NOW) + offsetMs).toISOString()
}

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

/** The same straight 100% → 85% curve, starting `offsetMs` away from now. */
function shiftedCurve(offsetMs: number, spanDays = 1.2): LastPracticed['curve'] {
  const points = Array.from({ length: 16 }, (_, index) => ({
    at: at(offsetMs + (spanDays * DAY_MS * index) / 15),
    retention: 1 - (0.15 * index) / 15,
  }))

  return { desired_retention: 0.9, points }
}

/** A pattern reviewed right now, with a straight curve from 100% to 85% over `spanDays`. */
function practicedWith(nextReviewDue: string, spanDays: number): LastPracticed {
  const points = Array.from({ length: 16 }, (_, index) => ({
    at: at((spanDays * DAY_MS * index) / 15),
    retention: 1 - (0.15 * index) / 15,
  }))

  return {
    pattern: {
      id: 4,
      pattern_name: 'BFS / DFS',
      slug: 'bfs-dfs',
      tier: 1,
      track: 'both',
      description: null,
      sort_order: null,
      created_at: NOW,
      updated_at: NOW,
    },
    state: {
      id: 2,
      pattern_id: 4,
      state: 'learning',
      stability: 1.29,
      difficulty: 5.11,
      step: 0,
      last_review: NOW,
      next_review_due: nextReviewDue,
      retrievability: 1,
      retention: 1,
      strength: 'building',
      created_at: NOW,
      updated_at: NOW,
    },
    retention: 1,
    attempts: 1,
    strength: 'building',
    curve: { desired_retention: 0.9, points },
  }
}

function dashboardFor(overview: UserOverview) {
  useDashboardStore().userOverview = overview

  return useUserDashboard()
}

describe('useUserDashboard', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.useFakeTimers()
    vi.setSystemTime(new Date(NOW))
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  describe('header and pending caption share one priority', () => {
    it('leads with overdue reviews', () => {
      const { subtitle, pendingCaption } = dashboardFor(
        overviewWith({ reviews: { pending: 2, overdue: 1, due_this_week: 2 } }),
      )

      expect(subtitle.value).toBe('Tienes 1 repaso vencido.')
      expect(pendingCaption.value).toBe('1 vencido')
    })

    it('then reviews due today', () => {
      const { subtitle, pendingCaption } = dashboardFor(
        overviewWith({ reviews: { pending: 3, overdue: 0, due_this_week: 3 } }),
      )

      expect(subtitle.value).toBe('3 patrones por repasar hoy.')
      expect(pendingCaption.value).toBe('Vencen hoy')
    })

    it('names the next review when the user is up to date', () => {
      const { subtitle, pendingCaption } = dashboardFor(
        overviewWith({
          review_queue: [
            {
              pattern: {
                id: 1,
                pattern_name: 'HashMap / HashSet',
                slug: 'hashmap-hashset',
                tier: 1,
              },
              next_review_due: at(3 * DAY_MS),
              retention: 0.97,
            },
          ],
        }),
      )

      expect(subtitle.value).toBe('Al día. Próximo repaso en 3 días: HashMap / HashSet.')
      expect(pendingCaption.value).toBe('Al día')
    })

    it('invites a first attempt and leaves the metrics out when nothing is started', () => {
      const { subtitle, isNew } = dashboardFor(overviewWith())

      expect(subtitle.value).toBe('Registra tu primer intento para empezar.')
      expect(isNew.value).toBe(true)
    })
  })

  describe('card tones', () => {
    it('colors pending reviews by how urgent they are', () => {
      const scheduled: ReviewQueueItem = {
        pattern: { id: 1, pattern_name: 'HashMap / HashSet', slug: 'hashmap-hashset', tier: 1 },
        next_review_due: at(3 * DAY_MS),
        retention: 0.97,
      }
      const tone = (pending: number, overdue: number) =>
        dashboardFor(
          overviewWith({
            reviews: { pending, overdue, due_this_week: pending },
            review_queue: [scheduled],
          }),
        ).pendingTone.value

      expect(tone(2, 1)).toBe('danger')
      expect(tone(3, 0)).toBe('warning')
      expect(tone(0, 0)).toBe('success')
    })

    it('colors the share solved without a hint', () => {
      const tone = (solved: number, total: number) =>
        dashboardFor(
          overviewWith({
            metrics: {
              total_reports: total,
              reports_last_7_days: 0,
              solved_without_hint: solved,
              average_review_duration_ms: null,
            },
          }),
        ).solvedTone.value

      expect(tone(8, 10)).toBe('success')
      expect(tone(5, 10)).toBe('warning')
      expect(tone(2, 10)).toBe('danger')
      expect(tone(0, 0)).toBe('default')
    })
  })

  describe('learning curve', () => {
    it('merges a review minutes away into the "today" tick and marker', () => {
      const { curveTicks, curveMarkers } = dashboardFor(
        overviewWith({ last_practiced: practicedWith(at(5 * MINUTE_MS), 1.2) }),
      )

      expect(curveTicks.value[0]?.label).toMatch(/^hoy · repaso \d{2}:\d{2}$/)
      expect(curveTicks.value).toHaveLength(2)
      // Reviewed just now: the curve's start and "now" are one dot, not two stacked.
      expect(curveMarkers.value.map((marker) => marker.tone)).toEqual(['current'])
    })

    it('keeps the start dot when the last review is well behind "now"', () => {
      const { curveMarkers } = dashboardFor(
        overviewWith({
          last_practiced: { ...practicedWith(at(DAY_MS), 1.2), curve: shiftedCurve(-DAY_MS) },
        }),
      )

      expect(curveMarkers.value[0]?.tone).toBe('start')
    })

    it('names the later review the same way every chart does', () => {
      const { curveTicks, curveMarkers } = dashboardFor(
        overviewWith({ last_practiced: practicedWith(at(DAY_MS), 1.2) }),
      )

      expect(curveTicks.value[1]?.label).toMatch(/^\d{1,2} [a-z]{3}$/)
      expect(curveMarkers.value[curveMarkers.value.length - 1]).toMatchObject({
        tone: 'target',
        label: 'Próximo repaso',
      })
    })
  })
})
