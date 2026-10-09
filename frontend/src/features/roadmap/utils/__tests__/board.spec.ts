import { describe, expect, it } from 'vitest'

import {
  COL_GAP,
  COL_W_MAX,
  COL_W_MIN,
  HEAD_H,
  PANEL_RESERVE,
  ROW_GAP,
  ROW_H,
  boardScrollLeft,
  columnSpan,
  columnWidth,
  layoutBoard,
  routeNearEdges,
} from '@/features/roadmap/utils/board'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'
import type { PatternTier } from 'types/memory'

function node(id: number, tier: PatternTier, overrides: Partial<RoadmapNode> = {}): RoadmapNode {
  return {
    id,
    name: `Pattern ${id}`,
    slug: `pattern-${id}`,
    tier,
    track: 'both',
    sort_order: 0,
    description: '',
    problems_count: 0,
    state: null,
    ...overrides,
  }
}

const solid: RoadmapNode['state'] = {
  strength: 'solid',
  retention: 0.9,
  next_review_due: null,
  is_overdue: false,
}

describe('layoutBoard', () => {
  it('stacks each tier in its own column', () => {
    const nodes = [node(1, 1), node(2, 1), node(3, 2)]
    const { pos } = layoutBoard(nodes, nodes)

    expect(pos.get(1)).toEqual({ x: 0, y: HEAD_H })
    expect(pos.get(2)).toEqual({ x: 0, y: HEAD_H + (ROW_H + ROW_GAP) })
    expect(pos.get(3)).toEqual({ x: COL_W_MIN + COL_GAP, y: HEAD_H })
  })

  it('sizes the board from the number of columns and the tallest one', () => {
    const nodes = [node(1, 1), node(2, 1), node(3, 1), node(4, 1), node(5, 1), node(6, 2)]
    const { width, height } = layoutBoard(nodes, nodes)

    expect(width).toBe(2 * COL_W_MIN + COL_GAP)
    expect(height).toBe(HEAD_H + 5 * (ROW_H + ROW_GAP))
  })

  it('grows the columns to fill the width on offer, and shifts the ones after them', () => {
    const nodes = [node(1, 1), node(2, 2), node(3, 3)]
    const { colW, columns, pos, width } = layoutBoard(nodes, nodes, 950)

    expect(colW).toBe(297)
    expect(columns[1]?.x).toBe(297 + COL_GAP)
    expect(pos.get(3)?.x).toBe(2 * (297 + COL_GAP))
    expect(width).toBe(3 * 297 + 2 * COL_GAP)
  })

  it('keeps four row slots so a short catalogue does not collapse the board', () => {
    const nodes = [node(1, 1)]
    const { height } = layoutBoard(nodes, nodes)

    expect(height).toBe(HEAD_H + 4 * (ROW_H + ROW_GAP))
  })

  it('keeps a filtered-out tier as an empty column and says so in the counter', () => {
    const nodes = [node(1, 1), node(2, 2), node(3, 2)]
    const { columns, pos } = layoutBoard(nodes, [nodes[0]!])

    expect(columns).toHaveLength(2)
    expect(columns[1]).toMatchObject({ tier: 2, shown: 0, total: 2 })
    expect(pos.has(2)).toBe(false)
  })

  it('measures progress as the share of the tier already solid or growing', () => {
    const nodes = [
      node(1, 1, { state: solid }),
      node(2, 1, { state: { ...solid, strength: 'growing' } }),
      node(3, 1, { state: { ...solid, strength: 'fragile' } }),
      node(4, 1),
    ]
    const { columns } = layoutBoard(nodes, nodes)

    expect(columns[0]?.progress).toBe(50)
  })
})

describe('columnWidth', () => {
  it('shares the width on offer between the columns, leaving no gap', () => {
    // 950px of card, three tiers: (950 - 2*30) / 3 = 296.7 -> 297, and 3*297 + 2*30 = 951.
    expect(columnWidth(3, 950)).toBe(297)
  })

  it('stops squeezing at the minimum and lets the board scroll instead', () => {
    expect(columnWidth(6, 950)).toBe(COL_W_MIN)
  })

  it('stops stretching at the maximum, so two tiers do not become absurd', () => {
    expect(columnWidth(2, 1600)).toBe(COL_W_MAX)
  })

  it('falls back to the minimum before the board has been measured', () => {
    expect(columnWidth(3, 0)).toBe(COL_W_MIN)
    expect(columnWidth(0, 950)).toBe(COL_W_MIN)
  })
})

describe('routeNearEdges', () => {
  const nodes = [node(1, 1), node(2, 1), node(3, 2)]
  const { pos } = layoutBoard(nodes, nodes)

  it('draws nothing while no pattern is selected', () => {
    expect(routeNearEdges(pos, null, [1], [3], COL_W_MIN)).toEqual([])
  })

  it('draws one connector per direct neighbour and no more', () => {
    expect(routeNearEdges(pos, 2, [1], [3], COL_W_MIN)).toHaveLength(2)
  })

  it('leaves the source on its right edge and enters the target on its left', () => {
    const [edge] = routeNearEdges(pos, 3, [1], [], COL_W_MIN)
    const source = pos.get(1)!
    const target = pos.get(3)!

    expect(edge?.d).toContain(`M${source.x + COL_W_MIN},${source.y + ROW_H / 2}`)
    expect(edge?.d).toContain(`${target.x - 2},${target.y + ROW_H / 2}`)
  })

  it('bows a same-column connector out to the right and points its arrow back', () => {
    const [edge] = routeNearEdges(pos, 2, [1], [], COL_W_MIN)
    const target = pos.get(2)!
    const y = target.y + ROW_H / 2

    // tip = -1, so the arrowhead base sits to the RIGHT of its point.
    expect(edge?.arrow).toBe(
      `M${target.x + COL_W_MIN - 2 + 5.5},${y - 4} L${target.x + COL_W_MIN - 2 + 5.5},${y + 4} L${target.x + COL_W_MIN - 2 - 1.5},${y} Z`,
    )
  })

  it('skips a neighbour the filter removed from the board', () => {
    const partial = layoutBoard(nodes, [nodes[1]!, nodes[2]!]).pos

    expect(routeNearEdges(partial, 3, [1], [], COL_W_MIN)).toEqual([])
  })
})

describe('boardScrollLeft', () => {
  // The real screen: a ~950px card, three tiers, so the columns fill it exactly and the window
  // covers the rightmost one until the board is given somewhere to scroll.
  const PAD = 16
  const CLIENT_W = 950
  const nodes = [node(1, 1), node(2, 2), node(3, 3)]
  const { pos, colW } = layoutBoard(nodes, nodes, CLIENT_W - PAD * 2)
  const view = CLIENT_W - PAD - PANEL_RESERVE

  function scrollFor(selectedId: number | null, nearIds: number[], scrollLeft = 0) {
    return boardScrollLeft({
      pos,
      colW,
      selectedId,
      nearIds,
      clientWidth: CLIENT_W,
      padLeft: PAD,
      scrollLeft,
    })
  }

  /** The column ends before the window starts — the whole point of the exercise. */
  function isClear(selectedId: number, left: number): boolean {
    return pos.get(selectedId)!.x + colW <= left + view
  }

  it('scrolls the selected column clear of the window', () => {
    // Tier 3 is the reported case: it sits under the window until the board scrolls.
    expect(isClear(3, 0)).toBe(false)
    expect(isClear(3, scrollFor(3, [3]))).toBe(true)
  })

  it('still clears it when a far prerequisite stretches the span past the clear area', () => {
    // Tier 1 -> Tier 3 spans the whole board, so framing the span cannot also frame the selection.
    // Preferring the span here is what left the selected column under the window.
    const left = scrollFor(3, [1, 3])

    expect(isClear(3, left)).toBe(true)
  })

  it('leaves a selection that is already clear where it is', () => {
    expect(scrollFor(1, [1])).toBe(0)
  })

  it('never scrolls past the start of the board', () => {
    expect(scrollFor(1, [1, 2, 3], 400)).toBeGreaterThanOrEqual(0)
  })

  it('does nothing without a selection, or for one that is not on the board', () => {
    expect(scrollFor(null, [], 120)).toBe(120)
    expect(scrollFor(99, [99], 120)).toBe(120)
  })
})

describe('columnSpan', () => {
  it('spans from the leftmost column to the right edge of the rightmost', () => {
    const nodes = [node(1, 1), node(2, 2), node(3, 3)]
    const { pos } = layoutBoard(nodes, nodes)

    expect(columnSpan(pos, [1, 3], COL_W_MIN)).toEqual({
      min: 0,
      max: 2 * (COL_W_MIN + COL_GAP) + COL_W_MIN,
    })
  })

  it('is null when none of the ids are on the board', () => {
    expect(columnSpan(new Map(), [1, 2], COL_W_MIN)).toBeNull()
  })
})
