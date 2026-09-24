import { STRENGTH_TONE } from '@/shared/utils/memory'
import type { Tone } from '@/shared/utils/tone'
import type { MemoryStrength } from 'types/memory'

/**
 * Strength colors for the map. It diverges from the app-wide `STRENGTH_TONE` on one key:
 * `growing` reads blue here instead of amber. The badges elsewhere use amber to mean "needs
 * attention soon"; on the roadmap the four strengths are read as a journey (grey → red → blue →
 * green), where blue is progress rather than a warning. Only this feature uses it.
 */
export const ROADMAP_STRENGTH_TONE: Record<MemoryStrength, Tone> = {
  ...STRENGTH_TONE,
  growing: 'telemetry',
}

/**
 * Hairline of a tinted chip, at the 40% the mockup uses. There is no shared `TONE_BORDER`: only
 * this view outlines its chips, every other badge in the app is fill-only.
 */
export const ROADMAP_TONE_BORDER: Record<Tone, string> = {
  default: 'border-hairline',
  telemetry: 'border-telemetry-cyan/40',
  success: 'border-success/40',
  warning: 'border-warning/40',
  danger: 'border-danger/40',
}

/** Bootstrap icon of each strength, mirroring `StrengthBadge`. */
export const ROADMAP_STRENGTH_ICON: Record<MemoryStrength, string> = {
  building: 'bi-hourglass-split',
  fragile: 'bi-exclamation-triangle',
  growing: 'bi-graph-up-arrow',
  solid: 'bi-shield-check',
}
