import { computed } from 'vue'

import { RESULT_COLOR, TONE_CHART } from '@/shared/components/charts/palette'
import { retentionDomain, valueAt } from '@/shared/components/charts/series'
import type {
  ChartMarker,
  ChartPoint,
  ChartThreshold,
  ChartTick,
  DistributionSegment,
} from '@/shared/components/charts/types'
import {
  formatDayMonth,
  formatDayMonthTime,
  formatRelativeDue,
  formatTime,
  isSameLocalDay,
  parseApiDate,
} from '@/shared/utils/date'
import { useDashboardStore } from '@/features/Dashboard/stores/dashboardStore'
import { useTourDemo } from '@/features/onboarding/composables/useTourDemo'
import { withCurveDemo } from '@/features/onboarding/demo/curveDemo'
import { plural } from '@/shared/utils/format'
import {
  DESIRED_RETENTION,
  difficultyLevel,
  FAIR_RETENTION,
  RESULT_LABEL,
  retentionTone,
  STRENGTH_LABEL,
  STRENGTH_TONE,
} from '@/shared/utils/memory'
import type { StateTone, Tone } from '@/shared/utils/tone'
import type { MemoryStrength, ReportResult } from 'types/memory'

const QUEUE_SIZE = 5
/** A review closer to "now" than this share of the curve is drawn as the same point. */
const SAME_POINT_SHARE = 0.02
/**
 * The curve's start dot is dropped when "now" is this close: two 8px dots closer than ~5% of the
 * width read as one smudge, and "today" is the one that matters.
 */
const START_MERGE_SHARE = 0.05
/** Solved-without-hint shares that read as good (green) or fair (amber); anything lower is red. */
const GOOD_SOLVED_SHARE = 0.7
const FAIR_SOLVED_SHARE = 0.4

/** Chart color of a retention value, on the same scale as the cards. */
export function retentionColor(value: number | null): string {
  return TONE_CHART[retentionTone(value)]
}

/** Everything UserDashboardView renders, derived from the dashboard store. */
export function useUserDashboard() {
  const store = useDashboardStore()
  // Captured once when the view is created: relative dates do not tick while the page stays open.
  const now = new Date()

  // The welcome tour explains the learning curve, which a new account does not have yet. While it
  // stands on this page the curve and last-report cards read an example; the rest stays real.
  const demo = useTourDemo('curve')
  const overview = computed(() =>
    demo.value && store.userOverview ? withCurveDemo(store.userOverview, now) : store.userOverview,
  )

  function relativeDue(iso: string | null | undefined): string {
    const due = parseApiDate(iso)

    return due ? formatRelativeDue(due, now) : '—'
  }

  function isOverdue(iso: string | null | undefined): boolean {
    const due = parseApiDate(iso)

    return due !== null && due < now
  }

  // --- Header and cards -----------------------------------------------------------------------

  /** One priority for the header and the "Repasos pendientes" caption, so they never disagree. */
  const reviewStatus = computed<'overdue' | 'due-today' | 'clear' | 'new'>(() => {
    const reviews = overview.value?.reviews
    if (reviews && reviews.overdue > 0) return 'overdue'
    if (reviews && reviews.pending > 0) return 'due-today'

    // Nothing scheduled yet: "up to date" would be true, but it contradicts the invitation to start.
    return overview.value?.review_queue.length ? 'clear' : 'new'
  })

  /** Nothing practiced yet: the metrics would be all zeros, so the empty state speaks alone. */
  const isNew = computed(() => reviewStatus.value === 'new')

  const subtitle = computed(() => {
    const data = overview.value
    if (!data) return ''
    const { overdue, pending } = data.reviews
    if (reviewStatus.value === 'overdue') {
      return `Tienes ${overdue} ${plural(overdue, 'repaso vencido', 'repasos vencidos')}.`
    }
    if (reviewStatus.value === 'due-today') {
      return `${pending} ${plural(pending, 'patrón', 'patrones')} por repasar hoy.`
    }

    const next = data.review_queue[0]
    if (!next) return 'Registra tu primer intento para empezar.'

    return `Al día. Próximo repaso ${relativeDue(next.next_review_due)}: ${next.pattern.pattern_name}.`
  })

  /** Caption under "Repasos pendientes"; its color comes from `pendingTone`. */
  const pendingCaption = computed(() => {
    const reviews = overview.value?.reviews
    if (!reviews || reviewStatus.value === 'clear') return 'Al día'
    if (reviewStatus.value === 'overdue') {
      return `${reviews.overdue} ${plural(reviews.overdue, 'vencido', 'vencidos')}`
    }

    return plural(reviews.pending, 'Vence hoy', 'Vencen hoy')
  })

  const pendingTone = computed<StateTone>(() => {
    if (reviewStatus.value === 'overdue') return 'danger'

    return reviewStatus.value === 'due-today' ? 'warning' : 'success'
  })

  const solvedTone = computed<StateTone>(() => {
    const metrics = overview.value?.metrics
    if (!metrics || metrics.total_reports === 0) return 'default'
    const share = metrics.solved_without_hint / metrics.total_reports
    if (share >= GOOD_SOLVED_SHARE) return 'success'

    return share >= FAIR_SOLVED_SHARE ? 'warning' : 'danger'
  })

  const solvedShare = computed(() => {
    const metrics = overview.value?.metrics
    if (!metrics || metrics.total_reports === 0) return '—'

    return `${Math.round((metrics.solved_without_hint / metrics.total_reports) * 100)}%`
  })

  // --- Learning curve -------------------------------------------------------------------------

  const lastPracticed = computed(() => overview.value?.last_practiced ?? null)

  const curvePoints = computed<ChartPoint[]>(() => {
    const points = lastPracticed.value?.curve?.points ?? []

    return points.flatMap((point) => {
      const at = parseApiDate(point.at)

      return at ? [{ x: at.getTime(), y: point.retention }] : []
    })
  })

  const curveRange = computed(() => {
    const points = curvePoints.value
    if (points.length === 0) return null

    return { start: points[0]!.x, end: points[points.length - 1]!.x }
  })

  const nowOnCurve = computed(() => {
    const range = curveRange.value

    return range !== null && now.getTime() >= range.start && now.getTime() <= range.end
  })

  /** Where "today" sits on the curve, or null when it falls outside it. */
  const curveNow = computed(() => (nowOnCurve.value ? now.getTime() : null))

  const reviewDue = computed(() => {
    const due = parseApiDate(lastPracticed.value?.state?.next_review_due)
    const range = curveRange.value
    if (!due || !range) return null

    return due.getTime() <= range.end ? due : null
  })

  /** The review lands on "today" when it is too close to tell apart on the curve. */
  const reviewIsNow = computed(() => {
    const due = reviewDue.value
    const range = curveRange.value
    if (!due || !range || !nowOnCurve.value) return false

    return Math.abs(due.getTime() - now.getTime()) <= (range.end - range.start) * SAME_POINT_SHARE
  })

  const curveMarkers = computed<ChartMarker[]>(() => {
    const points = curvePoints.value
    if (points.length === 0) return []

    const start = points[0]!
    const range = curveRange.value
    // A review done minutes ago puts "now" on top of the curve's start: one dot, not two stacked.
    const startIsNow =
      nowOnCurve.value &&
      range !== null &&
      now.getTime() - start.x <= (range.end - range.start) * START_MERGE_SHARE
    const markers: ChartMarker[] = startIsNow ? [] : [{ x: start.x, y: start.y, tone: 'start' }]
    if (nowOnCurve.value) {
      markers.push({
        x: now.getTime(),
        y: valueAt(curvePoints.value, now.getTime()),
        tone: 'current',
      })
    }
    const due = reviewDue.value
    if (due && !reviewIsNow.value) {
      markers.push({
        x: due.getTime(),
        y: valueAt(curvePoints.value, due.getTime()),
        tone: 'target',
        label: 'Próximo repaso',
      })
    }

    return markers
  })

  // Listed by priority: the chart drops any tick too close to one listed earlier.
  const curveTicks = computed<ChartTick[]>(() => {
    const range = curveRange.value
    if (!range) return []

    const ticks: ChartTick[] = []
    const due = reviewDue.value
    const dueToday = due !== null && isSameLocalDay(now, due)

    if (nowOnCurve.value) {
      ticks.push({
        value: now.getTime(),
        label: due && dueToday ? `hoy · repaso ${formatTime(due)}` : `hoy · ${formatDayMonth(now)}`,
      })
    }
    if (due && !(dueToday && nowOnCurve.value)) {
      ticks.push({
        value: due.getTime(),
        label: dueToday
          ? `repaso · ${formatTime(due)}`
          : formatDayMonth(due),
      })
    }
    ticks.push({ value: range.start, label: formatDayMonth(new Date(range.start)) })

    return ticks
  })

  const curveThreshold = computed<ChartThreshold>(() => {
    const desired = lastPracticed.value?.curve?.desired_retention ?? DESIRED_RETENTION

    return { value: desired, label: `meta ${Math.round(desired * 100)}%` }
  })

  /** The last practiced pattern's FSRS difficulty on the easy/medium/hard scale. */
  const lastDifficulty = computed(() => difficultyLevel(lastPracticed.value?.state?.difficulty))

  /** Color role of today's retention of the last practiced pattern. */
  const recallTone = computed<Tone>(() => retentionTone(lastPracticed.value?.retention ?? null))

  const curveDomain = computed<[number, number]>(() =>
    retentionDomain(
      curvePoints.value.map((point) => point.y),
      curveThreshold.value.value,
    ),
  )

  // --- Last report ----------------------------------------------------------------------------

  const lastReportDate = computed(() => {
    const created = parseApiDate(overview.value?.last_report?.created_at)

    return created ? formatDayMonthTime(created) : ''
  })

  // --- Distributions --------------------------------------------------------------------------

  const strengthSegments = computed<DistributionSegment[]>(() => {
    const breakdown = overview.value?.strength_breakdown
    if (!breakdown) return []

    return (Object.keys(STRENGTH_TONE) as MemoryStrength[]).map((key) => ({
      key,
      label: STRENGTH_LABEL[key],
      value: breakdown[key],
      color: TONE_CHART[STRENGTH_TONE[key]],
    }))
  })

  const patternsStarted = computed(() =>
    strengthSegments.value.reduce((sum, segment) => sum + segment.value, 0),
  )

  const atRiskMessage = computed(() => {
    const names = (overview.value?.review_queue ?? [])
      .filter((item) => item.retention !== null && item.retention < FAIR_RETENTION)
      .map((item) => item.pattern.pattern_name)
    if (names.length === 0) return ''
    const list =
      names.length === 1
        ? names[0]
        : `${names.slice(0, -1).join(', ')} y ${names[names.length - 1]}`
    const verb = names.length === 1 ? 'cayó' : 'cayeron'

    return `${list} ${verb} por debajo del ${FAIR_RETENTION * 100}% de retención.`
  })

  const resultSegments = computed<DistributionSegment[]>(() => {
    const breakdown = overview.value?.result_breakdown
    if (!breakdown) return []

    return (Object.keys(RESULT_COLOR) as ReportResult[]).map((key) => ({
      key,
      label: RESULT_LABEL[key],
      value: breakdown[key],
      color: RESULT_COLOR[key],
    }))
  })

  // --- Queue and activity ---------------------------------------------------------------------

  const queue = computed(() => overview.value?.review_queue.slice(0, QUEUE_SIZE) ?? [])

  const activityCounts = computed(() => overview.value?.activity.map((day) => day.count) ?? [])

  const activityTotal = computed(() => activityCounts.value.reduce((sum, count) => sum + count, 0))

  /** Captions under the bars: the first and the middle day (the last one reads "hoy"). */
  const activityAxis = computed(() => {
    const activityDays = overview.value?.activity ?? []
    const caption = (index: number) => {
      const day = activityDays[index]

      // Activity days are calendar dates; noon keeps them on the same day in any time zone.
      return day ? formatDayMonth(new Date(`${day.date}T12:00:00`)) : ''
    }

    return { first: caption(0), middle: caption(Math.floor((activityDays.length - 1) / 2)) }
  })

  return {
    store,
    demo,
    overview,
    isNew,
    subtitle,
    pendingCaption,
    pendingTone,
    solvedShare,
    solvedTone,
    lastPracticed,
    curvePoints,
    curveNow,
    curveMarkers,
    curveTicks,
    curveThreshold,
    curveDomain,
    recallTone,
    lastDifficulty,
    lastReportDate,
    strengthSegments,
    patternsStarted,
    atRiskMessage,
    resultSegments,
    queue,
    activityCounts,
    activityTotal,
    activityAxis,
    relativeDue,
    isOverdue,
  }
}
