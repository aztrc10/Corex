let sequence = 0

/**
 * Stable, collision-free DOM id for a component instance. Used to wire labels,
 * descriptions and `aria-labelledby` without asking every caller for an id.
 */
export function uid(prefix: string): string {
  sequence += 1

  return `${prefix}-${sequence}`
}
