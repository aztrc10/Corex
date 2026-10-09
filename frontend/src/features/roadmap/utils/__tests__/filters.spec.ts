import { describe, expect, it } from 'vitest'

import {
  BOARD_FILTERS,
  LIST_FILTERS,
  filterCounts,
  matchesFilter,
} from '@/features/roadmap/utils/filters'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

function node(id: number, name: string, overrides: Partial<RoadmapNode> = {}): RoadmapNode {
  return {
    id,
    name,
    slug: `pattern-${id}`,
    tier: 1,
    track: 'both',
    sort_order: 0,
    description: '',
    problems_count: 0,
    state: null,
    ...overrides,
  }
}

const base = {
  strength: 'solid' as const,
  retention: 0.9,
  next_review_due: '2026-09-30T10:00:00.000000Z',
  is_overdue: false,
}

const nodes = [
  node(1, 'Sliding Window', { state: base }),
  node(2, 'Two Pointers', { state: { ...base, strength: 'fragile', is_overdue: true } }),
  node(3, 'Sliding Puzzle', { state: { ...base, strength: 'growing' } }),
  node(4, 'Trie'),
]

describe('matchesFilter', () => {
  it('lets everything through on "all"', () => {
    expect(nodes.every((n) => matchesFilter(n, 'all'))).toBe(true)
  })

  it('matches each strength, overdue and unpracticed', () => {
    expect(nodes.filter((n) => matchesFilter(n, 'solid')).map((n) => n.id)).toEqual([1])
    expect(nodes.filter((n) => matchesFilter(n, 'fragile')).map((n) => n.id)).toEqual([2])
    expect(nodes.filter((n) => matchesFilter(n, 'growing')).map((n) => n.id)).toEqual([3])
    expect(nodes.filter((n) => matchesFilter(n, 'due')).map((n) => n.id)).toEqual([2])
    expect(nodes.filter((n) => matchesFilter(n, 'none')).map((n) => n.id)).toEqual([4])
  })
})

describe('filterCounts', () => {
  it('counts every filter, so the chips map where else to go', () => {
    const counts = filterCounts(nodes)

    expect(counts.all).toBe(4)
    expect(counts.due).toBe(1)
    expect(counts.none).toBe(1)
    expect(counts.solid).toBe(1)
  })

  it('counts against the whole catalogue, not the active filter', () => {
    const counts = filterCounts(nodes)

    expect(counts.all).toBe(nodes.length)
    expect(counts.growing).toBe(1)
  })
})

describe('the two filter sets', () => {
  it('gives the phone a subset of the board chips, in the same order', () => {
    const boardKeys = BOARD_FILTERS.map((f) => f.key)
    const listKeys = LIST_FILTERS.map((f) => f.key)

    expect(listKeys).toEqual(['all', 'due', 'fragile', 'none'])
    expect(listKeys.every((key) => boardKeys.includes(key))).toBe(true)
  })
})
