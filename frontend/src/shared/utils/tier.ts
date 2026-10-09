const TIER_NOTE: Record<number, string> = {
  1: 'Fundamentos',
  2: 'Núcleo',
  3: 'Intermedio',
  4: 'Avanzado',
  5: 'Especialista',
}

/** What each tier is for, in one word. Unknown tiers simply get no note. */
export function tierNote(tier: number): string {
  return TIER_NOTE[tier] ?? ''
}

/** The tier spelled out with its meaning, e.g. "Tier 1 · Fundamentos", for tooltips and filters. */
export function tierLabel(tier: number): string {
  const note = tierNote(tier)

  return note ? `Tier ${tier} · ${note}` : `Tier ${tier}`
}
