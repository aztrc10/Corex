import { computed } from 'vue'

import { chartColors } from '@/shared/components/charts/palette'
import { valueAt } from '@/shared/components/charts/series'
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
  formatDueDate,
  formatRelativeDue,
  formatTime,
  isSameLocalDay,
  parseApiDate,
} from '@/shared/utils/date'
import { useDashboardStore } from '@/features/Dashboard/stores/dashboardStore'
import type {
  MemoryStrength,
  PatternState,
  ReportResult,
} from '@/features/Dashboard/types/dashboard'

const AT_RISK_RETENTION = 0.8
const HEALTHY_RETENTION = 0.95
const QUEUE_SIZE = 5
/** A review closer to "now" than this share of the curve is drawn as the same point. */
const SAME_POINT_SHARE = 0.02
/** Fallback when the curve does not say which retention the scheduler targets. */
const DEFAULT_DESIRED_RETENTION = 0.9
/** Room below the lowest point, so the marker label fits above the x axis. */
const CURVE_FLOOR_PADDING = 0.04
/** The y axis floor snaps down to 5% steps (20 per unit). */
const CURVE_FLOOR_STEPS = 20

export const STATE_LABEL: Record<PatternState['state'], string> = {
  learning: 'Aprendiendo',
  review: 'Repaso',
  relearning: 'Reaprendiendo',
}

// Key order is the segment order of the distribution bars.
export const STRENGTH: Record<
  MemoryStrength,
  { label: string; variant: 'neutral' | 'danger' | 'primary' | 'success'; color: string }
> = {
  building: { label: 'En construcción', variant: 'neutral', color: chartColors.neutral },
  fragile: { label: 'Frágil', variant: 'danger', color: chartColors.danger },
  growing: { label: 'Creciendo', variant: 'primary', color: chartColors.series },
  solid: { label: 'Sólido', variant: 'success', color: chartColors.success },
}

export const RESULT: Record<
  ReportResult,
  { label: string; icon: string; tone: string; color: string }
> = {
  easy_solved: {
    label: 'Fácil',
    icon: 'bi-lightning-charge',
    tone: 'bg-success/14 text-success',
    color: chartColors.success,
  },
  solved: {
    label: 'Resuelto',
    icon: 'bi-check-lg',
    tone: 'bg-success/14 text-success',
    color: chartColors.series,
  },
  hinted: {
    label: 'Con pista',
    icon: 'bi-lightbulb',
    tone: 'bg-on-surface/8 text-on-surface-variant',
    color: chartColors.neutral,
  },
  failed: {
    label: 'Fallido',
    icon: 'bi-x-lg',
    tone: 'bg-danger/12 text-danger',
    color: chartColors.danger,
  },
}

export function percent(value: number | null): string {
  return value === null ? '—' : `${Math.round(value * 100)}%`
}

export function stabilityDays(value: number | null | undefined): string {
  return value === null || value === undefined ? '—' : `${value.toFixed(1)} d`
}

export function difficultyScore(value: number | null | undefined): string {
  return value === null || value === undefined ? '—' : value.toFixed(2)
}

/** Retention as a whole percentage (0–100), or undefined when unknown. */
export function retentionPercent(value: number | null): number | undefined {
  return value === null ? undefined : Math.round(value * 100)
}

/** "13:00" (minutes:seconds). */
export function clock(ms: number | null): string {
  if (ms === null) return '—'
  const totalSeconds = Math.round(ms / 1000)

  return `${Math.floor(totalSeconds / 60)}:${String(totalSeconds % 60).padStart(2, '0')}`
}

/** "21 m 0 s" */
export function duration(ms: number | null): string {
  if (ms === null) return '—'
  const totalSeconds = Math.round(ms / 1000)

  return `${Math.floor(totalSeconds / 60)} m ${totalSeconds % 60} s`
}

export function plural(count: number, one: string, many: string): string {
  return count === 1 ? one : many
}

export function retentionColor(value: number | null): string {
  if (value === null) return chartColors.neutral
  if (value < AT_RISK_RETENTION) return chartColors.danger

  return value < HEALTHY_RETENTION ? chartColors.series : chartColors.success
}

/** Everything UserDashboardView renders, derived from the dashboard store. */
export function useUserDashboard() {
  const store = useDashboardStore()

  const overview = computed(() => store.userOverview)
  // Captured once when the view is created: relative dates do not tick while the page stays open.
  const now = new Date()

  function relativeDue(iso: string | null | undefined): string {
    const due = parseApiDate(iso)

    return due ? formatRelativeDue(due, now) : '—'
  }

  function dueDate(iso: string | null | undefined): string {
    const due = parseApiDate(iso)

    return due ? formatDueDate(due, now) : '—'
  }

  function isOverdue(iso: string | null | undefined): boolean {
    const due = parseApiDate(iso)

    return due !== null && due < now
  }

  // --- Header and cards -----------------------------------------------------------------------

  /** One priority for the header and the "Repasos pendientes" caption, so they never disagree. */
  const reviewStatus = computed<'overdue' | 'due-today' | 'clear'>(() => {
    const reviews = overview.value?.reviews
    if (reviews && reviews.overdue > 0) return 'overdue'
    if (reviews && reviews.pending > 0) return 'due-today'

    return 'clear'
  })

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

  const pendingCaption = computed(() => {
    const reviews = overview.value?.reviews
    if (!reviews || reviewStatus.value === 'clear') return { text: 'Al día', overdue: false }
    if (reviewStatus.value === 'overdue') {
      return {
        text: `${reviews.overdue} ${plural(reviews.overdue, 'vencido', 'vencidos')}`,
        overdue: true,
      }
    }

    return { text: plural(reviews.pending, 'Vence hoy', 'Vencen hoy'), overdue: false }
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

    const markers: ChartMarker[] = [{ x: points[0]!.x, y: points[0]!.y, tone: 'start' }]
    if (nowOnCurve.value) {
      markers.push({
        x: now.getTime(),
        y: valueAt(curvePoints.value, now.getTime()),
        tone: 'current',
      })
    }
    const due = reviewDue.value
    if (due && !reviewIsNow.value) {
      const retention = valueAt(curvePoints.value, due.getTime())
      markers.push({
        x: due.getTime(),
        y: retention,
        tone: 'target',
        label: `baja a ${percent(retention)}`,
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
          : `${formatDayMonth(due)} · repaso sugerido`,
      })
    }
    ticks.push({ value: range.start, label: formatDayMonth(new Date(range.start)) })

    return ticks
  })

  const curveThreshold = computed<ChartThreshold>(() => {
    const desired = lastPracticed.value?.curve?.desired_retention ?? DEFAULT_DESIRED_RETENTION

    return { value: desired, label: `umbral de repaso ${Math.round(desired * 100)}%` }
  })

  const curveDomain = computed<[number, number]>(() => {
    const lowest = Math.min(
      ...curvePoints.value.map((point) => point.y),
      curveThreshold.value.value,
    )

    const floor = Math.floor((lowest - CURVE_FLOOR_PADDING) * CURVE_FLOOR_STEPS) / CURVE_FLOOR_STEPS

    return [Math.max(0, floor), 1]
  })

  // --- Last report ----------------------------------------------------------------------------

  const lastReportDate = computed(() => {
    const created = parseApiDate(overview.value?.last_report?.created_at)

    return created ? formatDayMonthTime(created) : ''
  })

  const problemUrlLabel = computed(
    () => overview.value?.last_report?.problem.url?.replace(/^https?:\/\//, '') ?? '',
  )

  // --- Distributions --------------------------------------------------------------------------

  const strengthSegments = computed<DistributionSegment[]>(() => {
    const breakdown = overview.value?.strength_breakdown
    if (!breakdown) return []

    return (Object.keys(STRENGTH) as MemoryStrength[]).map((key) => ({
      key,
      label: STRENGTH[key].label,
      value: breakdown[key],
      color: STRENGTH[key].color,
    }))
  })

  const patternsStarted = computed(() =>
    strengthSegments.value.reduce((sum, segment) => sum + segment.value, 0),
  )

  const atRiskMessage = computed(() => {
    const names = (overview.value?.review_queue ?? [])
      .filter((item) => item.retention !== null && item.retention < AT_RISK_RETENTION)
      .map((item) => item.pattern.pattern_name)
    if (names.length === 0) return ''
    const list =
      names.length === 1
        ? names[0]
        : `${names.slice(0, -1).join(', ')} y ${names[names.length - 1]}`
    const verb = names.length === 1 ? 'cayó' : 'cayeron'

    return `${list} ${verb} por debajo del ${AT_RISK_RETENTION * 100}% de retención.`
  })

  const resultSegments = computed<DistributionSegment[]>(() => {
    const breakdown = overview.value?.result_breakdown
    if (!breakdown) return []

    return (Object.keys(RESULT) as ReportResult[]).map((key) => ({
      key,
      label: RESULT[key].label,
      value: breakdown[key],
      color: RESULT[key].color,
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
    overview,
    subtitle,
    pendingCaption,
    solvedShare,
    lastPracticed,
    curvePoints,
    curveNow,
    curveMarkers,
    curveTicks,
    curveThreshold,
    curveDomain,
    lastReportDate,
    problemUrlLabel,
    strengthSegments,
    patternsStarted,
    atRiskMessage,
    resultSegments,
    queue,
    activityCounts,
    activityTotal,
    activityAxis,
    relativeDue,
    dueDate,
    isOverdue,
  }
}
