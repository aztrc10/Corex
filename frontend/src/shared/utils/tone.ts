/**
 * Color roles shared by cards, badges and meters, so every screen colors a state the same way.
 *
 * - `danger`: needs action (overdue, retention under 80%, fragile, failed).
 * - `warning`: needs attention soon (due today, retention 80–90%, growing, solved with a hint).
 * - `success`: going well (up to date, on target, solid, streak, solved easily).
 * - `telemetry`: your activity, what you log and what comes next (reports, attempts, time, upcoming).
 * - `default`: neutral or no data yet.
 */
export type Tone = 'default' | 'telemetry' | 'success' | 'warning' | 'danger'

/** The tones that state how something is going. A figure is colored only by one of these. */
export type StateTone = Exclude<Tone, 'telemetry'>

/** A tone fit for a figure: activity is not a state, so it reads neutral there. */
export function asStateTone(tone: Tone): StateTone {
  return tone === 'telemetry' ? 'default' : tone
}

/** Text color of each tone; `default` is the neutral secondary text. */
export const TONE_TEXT: Record<Tone, string> = {
  default: 'text-on-surface-variant',
  telemetry: 'text-telemetry-cyan',
  success: 'text-success',
  warning: 'text-warning',
  danger: 'text-danger',
}

/** Solid fill of each tone, for bars and dots. */
export const TONE_FILL: Record<Tone, string> = {
  default: 'bg-on-surface-variant',
  telemetry: 'bg-telemetry-cyan',
  success: 'bg-success',
  warning: 'bg-warning',
  danger: 'bg-danger',
}

/** Soft tinted background of each tone, for chips and icon tiles (pair it with `TONE_TEXT`). */
export const TONE_TINT: Record<Tone, string> = {
  default: 'bg-on-surface/8',
  telemetry: 'bg-telemetry-cyan/12',
  success: 'bg-success/12',
  warning: 'bg-warning/12',
  danger: 'bg-danger/12',
}

/** A review's tone: overdue asks for action, one due today needs attention, a future one is activity. */
export function dueTone(isOverdue: boolean, isToday: boolean): Tone {
  if (isOverdue) return 'danger'

  return isToday ? 'warning' : 'telemetry'
}
