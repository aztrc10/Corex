import { describe, expect, it } from 'vitest'

import { formatDueShort, metaLabel, subLabel } from '@/features/roadmap/utils/labels'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

const NOW = new Date('2026-09-23T12:00:00.000Z')

function node(overrides: Partial<RoadmapNode> = {}): RoadmapNode {
  return {
    id: 1,
    name: 'Sliding Window',
    slug: 'sliding-window',
    tier: 1,
    track: 'both',
    sort_order: 0,
    description: '',
    problems_count: 0,
    state: null,
    ...overrides,
  }
}

function state(overrides: Partial<NonNullable<RoadmapNode['state']>> = {}) {
  return {
    strength: 'solid' as const,
    retention: 0.91,
    next_review_due: '2026-09-27T12:00:00.000000Z',
    is_overdue: false,
    ...overrides,
  }
}

const NO_NEIGHBOURS = { prerequisites: 0, dependents: 0, unmet: 0 }

describe('formatDueShort', () => {
  // Exactly 24h apart, so the calendar-day delta is the same in every time zone the test may run in.
  it('names the nearby days instead of counting them', () => {
    expect(formatDueShort('2026-09-23T12:00:00.000000Z', NOW)).toBe('Hoy')
    expect(formatDueShort('2026-09-24T12:00:00.000000Z', NOW)).toBe('Mañana')
    expect(formatDueShort('2026-09-22T12:00:00.000000Z', NOW)).toBe('Ayer')
  })

  it('counts the rest in days, forwards and backwards', () => {
    expect(formatDueShort('2026-09-27T12:00:00.000000Z', NOW)).toBe('En 4 d')
    expect(formatDueShort('2026-09-21T12:00:00.000000Z', NOW)).toBe('Hace 2 d')
  })

  it('falls back to a dash without a date', () => {
    expect(formatDueShort(null, NOW)).toBe('—')
  })
})

describe('metaLabel', () => {
  it('shows retention as a whole percentage when there is a memory to measure', () => {
    expect(metaLabel(node({ state: state() }), false)).toBe('91%')
  })

  it('says why there is no number instead of showing a blank', () => {
    expect(metaLabel(node(), false)).toBe('Nueva')
    expect(metaLabel(node(), true)).toBe('—')
    expect(metaLabel(node(), true, 'Bloq.')).toBe('Bloq.')
  })
})

describe('subLabel', () => {
  it('leads with the overdue review, because that is the only thing that matters then', () => {
    const overdue = node({
      state: state({ is_overdue: true, next_review_due: '2026-09-21T12:00:00.000000Z' }),
    })

    expect(subLabel(overdue, { prerequisites: 2, dependents: 1, unmet: 1 }, NOW)).toBe(
      'Repaso vencido · hace 2 d',
    )
  })

  it('counts only the prerequisites still unpracticed, which is what the copy promises', () => {
    expect(subLabel(node(), { prerequisites: 3, dependents: 0, unmet: 1 }, NOW)).toBe(
      'Requiere 1 sin practicar',
    )
  })

  it('separates a pattern ready to start from one with nothing before it', () => {
    expect(subLabel(node(), { prerequisites: 2, dependents: 0, unmet: 0 }, NOW)).toBe(
      'Listo para empezar',
    )
    expect(subLabel(node(), NO_NEIGHBOURS, NOW)).toBe('Sin prerrequisitos')
  })

  it('reports the next review, and what the pattern opens when it opens anything', () => {
    const practiced = node({ state: state() })

    expect(subLabel(practiced, NO_NEIGHBOURS, NOW)).toBe('Repaso en 4 d')
    expect(subLabel(practiced, { prerequisites: 0, dependents: 2, unmet: 0 }, NOW)).toBe(
      'Repaso en 4 d · abre 2',
    )
  })
})

describe('a pattern declared known', () => {
  const now = new Date('2026-09-28T12:00:00Z')
  const counts = { prerequisites: 1, dependents: 2, unmet: 1 }

  it('asks to be checked instead of reading as new or blocked', () => {
    expect(metaLabel(node(), true, 'Bloq.', true)).toBe('Comprobar')
    expect(subLabel(node(), counts, now, true)).toBe('Ya lo dominas')
  })

  it('shows its retention once a report proved it', () => {
    const proved = node({
      state: { strength: 'solid', retention: 0.92, next_review_due: null, is_overdue: false },
    })

    expect(metaLabel(proved, false, '—', true)).toBe('92%')
  })
})
