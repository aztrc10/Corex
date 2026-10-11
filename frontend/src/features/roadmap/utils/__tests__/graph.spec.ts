import { describe, expect, it } from 'vitest'

import { buildGraph, isBlocked } from '@/features/roadmap/utils/graph'
import type { RoadmapEdge, RoadmapNode } from '@/features/roadmap/types/roadmap'

function node(id: number, overrides: Partial<RoadmapNode> = {}): RoadmapNode {
  return {
    id,
    name: `Pattern ${id}`,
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

const practicedState: RoadmapNode['state'] = {
  strength: 'solid',
  retention: 0.9,
  next_review_due: '2026-09-30T10:00:00.000000Z',
  is_overdue: false,
}

// hashmap(1) -> twoPointers(2) -> sliding(3); sliding also requires hashmap directly.
const nodes = [node(1), node(2), node(3)]
const edges: RoadmapEdge[] = [
  { pattern_id: 2, prerequisite_pattern_id: 1 },
  { pattern_id: 3, prerequisite_pattern_id: 2 },
  { pattern_id: 3, prerequisite_pattern_id: 1 },
]

describe('buildGraph', () => {
  it('indexes prerequisites and dependents in both directions', () => {
    const graph = buildGraph(nodes, edges)

    expect(graph.prerequisites.get(2)).toEqual([1])
    expect(graph.prerequisites.get(3)).toEqual([2, 1])
    expect(graph.dependents.get(1)).toEqual([2, 3])
    expect(graph.dependents.get(2)).toEqual([3])
  })

  it('gives every node an empty list even with no edges', () => {
    const graph = buildGraph([node(9)], [])

    expect(graph.prerequisites.get(9)).toEqual([])
    expect(graph.dependents.get(9)).toEqual([])
  })
})

describe('isBlocked', () => {
  it('is false once the node itself has been practiced', () => {
    const list = [node(1, { state: practicedState }), node(2)]
    const graph = buildGraph(list, [{ pattern_id: 2, prerequisite_pattern_id: 1 }])
    const byId = new Map(list.map((n) => [n.id, n]))

    expect(isBlocked(list[1]!, graph, byId)).toBe(false)
  })

  it('is true when unpracticed and a prerequisite is also unpracticed', () => {
    const list = [node(1), node(2)]
    const graph = buildGraph(list, [{ pattern_id: 2, prerequisite_pattern_id: 1 }])
    const byId = new Map(list.map((n) => [n.id, n]))

    expect(isBlocked(list[1]!, graph, byId)).toBe(true)
  })

  it('is false when unpracticed but every prerequisite is already practiced', () => {
    const list = [node(1, { state: practicedState }), node(2)]
    const graph = buildGraph(list, [{ pattern_id: 2, prerequisite_pattern_id: 1 }])
    const byId = new Map(list.map((n) => [n.id, n]))

    expect(isBlocked(list[1]!, graph, byId)).toBe(false)
  })

  it('is false for a node with no prerequisites at all', () => {
    const list = [node(1)]
    const graph = buildGraph(list, [])
    const byId = new Map(list.map((n) => [n.id, n]))

    expect(isBlocked(list[0]!, graph, byId)).toBe(false)
  })

  it('counts a prerequisite the caller declared known as met', () => {
    const list = [node(1), node(2)]
    const graph = buildGraph(list, [{ pattern_id: 2, prerequisite_pattern_id: 1 }])
    const byId = new Map(list.map((n) => [n.id, n]))

    expect(isBlocked(list[1]!, graph, byId, new Set([1]))).toBe(false)
  })

  it('never blocks a pattern the caller declared known', () => {
    const list = [node(1), node(2)]
    const graph = buildGraph(list, [{ pattern_id: 2, prerequisite_pattern_id: 1 }])
    const byId = new Map(list.map((n) => [n.id, n]))

    expect(isBlocked(list[1]!, graph, byId, new Set([2]))).toBe(false)
  })

  it('ignores a prerequisite outside the patterns on screen', () => {
    const list = [node(2)]
    const graph = buildGraph(list, [{ pattern_id: 2, prerequisite_pattern_id: 1 }])
    const byId = new Map(list.map((n) => [n.id, n]))

    expect(isBlocked(list[0]!, graph, byId)).toBe(false)
  })
})
