/** Color roles shared by cards, badges and meters, so every screen colors a state the same way. */
export type Tone = 'default' | 'telemetry' | 'success' | 'warning' | 'danger'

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
