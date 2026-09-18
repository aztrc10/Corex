export function percent(value: number | null): string {
  return value === null ? '—' : `${Math.round(value * 100)}%`
}

/** Retention as a whole percentage (0–100), or undefined when unknown. */
export function retentionPercent(value: number | null): number | undefined {
  return value === null ? undefined : Math.round(value * 100)
}

export function stabilityDays(value: number | null | undefined): string {
  return value === null || value === undefined ? '—' : `${value.toFixed(1)} d`
}

export function difficultyScore(value: number | null | undefined): string {
  return value === null || value === undefined ? '—' : value.toFixed(2)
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

/** "Hace 8 días" from "hace 8 días", for captions that start a sentence. */
export function capitalize(text: string): string {
  return text.charAt(0).toUpperCase() + text.slice(1)
}
