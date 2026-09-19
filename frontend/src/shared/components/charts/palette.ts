import { RESULT_TONE } from '@/shared/utils/memory'
import type { Tone } from '@/shared/utils/tone'
import type { ReportResult } from 'types/memory'

const mix = (token: string, percent: number) =>
  `color-mix(in srgb, var(${token}) ${percent}%, transparent)`

/** Data colors shared by every chart. Built on the role tokens, so they follow the active theme. */
export const chartColors = {
  series: 'var(--color-telemetry-cyan)',
  seriesMuted: mix('--color-telemetry-cyan', 45),
  projection: mix('--color-telemetry-cyan', 50),
  guide: mix('--color-telemetry-cyan', 40),
  neutral: mix('--color-on-surface', 16),
  track: mix('--color-on-surface', 10),
  threshold: mix('--color-on-surface-variant', 55),
  startMarker: mix('--color-on-surface-variant', 60),
  muted: 'var(--color-on-surface-variant)',
  success: 'var(--color-success)',
  warning: 'var(--color-warning)',
  danger: 'var(--color-danger)',
  surface: 'var(--color-surface)',
  overdue: mix('--color-danger', 7),
} as const

/** The chart color of each tone, so charts follow the same meaning as cards and badges. */
export const TONE_CHART: Record<Tone, string> = {
  default: chartColors.neutral,
  telemetry: chartColors.series,
  success: chartColors.success,
  warning: chartColors.warning,
  danger: chartColors.danger,
}

/** One color per attempt result, matching `ResultBadge`. */
export const RESULT_COLOR: Record<ReportResult, string> = {
  easy_solved: TONE_CHART[RESULT_TONE.easy_solved],
  solved: TONE_CHART[RESULT_TONE.solved],
  hinted: TONE_CHART[RESULT_TONE.hinted],
  failed: TONE_CHART[RESULT_TONE.failed],
}
