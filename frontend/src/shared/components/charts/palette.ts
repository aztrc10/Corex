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
  danger: 'var(--color-danger)',
  surface: 'var(--color-surface)',
} as const
