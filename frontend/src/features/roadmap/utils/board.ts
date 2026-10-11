import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

// Geometry of the desktop board. Every pattern of a tier stacks in that tier's column, so there is
// no graph layout to compute: a node's place is `(tier index, row index)` and nothing else. The
// values come from the "Escala" mockup; only the column width is negotiated with the viewport.

/** Narrowest a column may get before the board starts scrolling instead of squeezing. */
export const COL_W_MIN = 196
/** Widest a column may get, so a two-tier catalogue does not stretch into absurd pills. */
export const COL_W_MAX = 320
export const COL_GAP = 30
export const ROW_H = 34
export const ROW_GAP = 7
/** Room above the first row for the column's title, counter, note and meter. */
export const HEAD_H = 62

/** The board keeps this many row slots even when every column is shorter, so it never collapses. */
const MIN_ROWS = 4
/** How far a connector between two nodes of the same column bows out to the right. */
const SAME_COLUMN_BOW = 26
/** Shortest horizontal reach of a connector crossing columns. */
const MIN_BOW = 24

export type NodePosition = { x: number; y: number }

export type BoardColumn = {
  tier: number
  x: number
  /** Patterns of this tier passing the active filter. */
  shown: number
  /** Patterns of this tier in the whole catalogue, filter or not. */
  total: number
  /** 0–100, the share of the tier already at `solid` or `growing`. */
  progress: number
}

export type BoardLayout = {
  pos: Map<number, NodePosition>
  columns: BoardColumn[]
  /** Width every column is drawn at, shared by the pills and the connector maths. */
  colW: number
  width: number
  height: number
}

/** A pattern already `solid` or `growing`: what fills a tier's meter and counts as progress. */
export function isFirm(node: RoadmapNode): boolean {
  return node.state?.strength === 'solid' || node.state?.strength === 'growing'
}

export type TierProgress = {
  tier: number
  total: number
  solid: number
  growing: number
  /** `solid` + `growing`: the patterns that count. */
  firm: number
  /** Patterns of the tier that do not count yet; the tier is reached at 0, its bar full. */
  missing: number
}

/** The pattern to work on next to move the current tier. */
export type NextStep = {
  name: string
  slug: string
  /** Its next review, for one already practiced; null for one never practiced. */
  due: string | null
}

export type GoalProgress = {
  tiers: TierProgress[]
  firm: number
  solid: number
  total: number
  /** The first tier not reached yet; null once every tier of the goal is. */
  current: TierProgress | null
  /** Null once the goal is reached. */
  next: NextStep | null
}

/**
 * How far a set of patterns (a goal's) is, tier by tier, counting the firm ones, and the pattern to
 * work on next: in the first tier not reached, the practiced one that does not count yet with the
 * nearest review, or else the first one never practiced, in learning order.
 */
export function goalProgress(nodes: RoadmapNode[]): GoalProgress {
  const tiers = [...new Set(nodes.map((node) => node.tier))]
    .sort((a, b) => a - b)
    .map((tier): TierProgress => {
      const inTier = nodes.filter((node) => node.tier === tier)
      const solid = inTier.filter((node) => node.state?.strength === 'solid').length
      const firm = inTier.filter(isFirm).length

      return {
        tier,
        total: inTier.length,
        solid,
        growing: firm - solid,
        firm,
        missing: inTier.length - firm,
      }
    })
  const current = tiers.find((row) => row.missing > 0) ?? null

  return {
    tiers,
    firm: tiers.reduce((sum, row) => sum + row.firm, 0),
    solid: tiers.reduce((sum, row) => sum + row.solid, 0),
    total: tiers.reduce((sum, row) => sum + row.total, 0),
    current,
    next: current ? nextStep(nodes.filter((node) => node.tier === current.tier)) : null,
  }
}

function nextStep(tier: RoadmapNode[]): NextStep | null {
  const pending = tier.filter((node) => !isFirm(node)).sort((a, b) => a.sort_order - b.sort_order)
  const due = (node: RoadmapNode) => node.state?.next_review_due ?? ''
  const practiced = pending
    .filter((node) => node.state?.next_review_due)
    .sort((a, b) => due(a).localeCompare(due(b)))
  const node = practiced[0] ?? pending.find((item) => item.state === null) ?? pending[0]

  return node ? { name: node.name, slug: node.slug, due: node.state?.next_review_due ?? null } : null
}

/**
 * Columns share the width on offer rather than sitting at a fixed size: with three tiers in a
 * 950px card a fixed 196px would leave a third of the board empty, and the names that do not fit
 * would truncate for no reason. Below `COL_W_MIN` the board scrolls instead of squeezing.
 */
export function columnWidth(count: number, available: number): number {
  if (count === 0 || available <= 0) return COL_W_MIN

  const fairShare = (available - (count - 1) * COL_GAP) / count

  return Math.round(Math.min(COL_W_MAX, Math.max(COL_W_MIN, fairShare)))
}

/**
 * Places every visible node on the board.
 *
 * `nodes` is the whole catalogue and drives which columns exist and what the counters compare
 * against; `visible` is what survived the filter and is what actually gets a position. A tier
 * filtered down to nothing therefore keeps its column, empty — the counter is what explains it.
 */
export function layoutBoard(
  nodes: RoadmapNode[],
  visible: RoadmapNode[],
  available = 0,
): BoardLayout {
  const tiers = [...new Set(nodes.map((node) => node.tier))].sort((a, b) => a - b)
  const pos = new Map<number, NodePosition>()
  const colW = columnWidth(tiers.length, available)
  let maxRows = 0

  const columns = tiers.map((tier, index): BoardColumn => {
    const x = index * (colW + COL_GAP)
    const shown = visible.filter((node) => node.tier === tier)
    const total = nodes.filter((node) => node.tier === tier)

    maxRows = Math.max(maxRows, shown.length)
    shown.forEach((node, row) => pos.set(node.id, { x, y: HEAD_H + row * (ROW_H + ROW_GAP) }))

    const done = total.filter(isFirm).length

    return {
      tier,
      x,
      shown: shown.length,
      total: total.length,
      progress: total.length === 0 ? 0 : Math.round((done / total.length) * 100),
    }
  })

  return {
    pos,
    columns,
    colW,
    width: Math.max(1, tiers.length) * colW + Math.max(0, tiers.length - 1) * COL_GAP,
    height: HEAD_H + Math.max(MIN_ROWS, maxRows) * (ROW_H + ROW_GAP),
  }
}

export type BoardEdge = {
  /** The connector itself. */
  d: string
  /** The filled arrowhead sitting on the target. */
  arrow: string
}

/** A cubic connector from `a` to `b`, entering the target on its left edge. */
function connector(a: NodePosition, b: NodePosition, colW: number): BoardEdge {
  // Two nodes of one column cannot be joined left-to-right, so the curve leaves and re-enters on
  // the right side, bowing outwards, and its arrowhead points back at the column.
  const sameColumn = a.x === b.x
  const x1 = sameColumn ? a.x + colW - 12 : a.x + colW
  const y1 = a.y + ROW_H / 2
  const x2 = sameColumn ? b.x + colW - 2 : b.x - 2
  const y2 = b.y + ROW_H / 2
  const bow = sameColumn ? SAME_COLUMN_BOW : Math.max(MIN_BOW, (x2 - x1) * 0.45)
  const tip = sameColumn ? -1 : 1

  return {
    d: sameColumn
      ? `M${x1},${y1} C${x1 + bow},${y1} ${x2 + bow},${y2} ${x2},${y2}`
      : `M${x1},${y1} C${x1 + bow},${y1} ${x2 - bow},${y2} ${x2},${y2}`,
    arrow: `M${x2 - tip * 5.5},${y2 - 4} L${x2 - tip * 5.5},${y2 + 4} L${x2 + tip * 1.5},${y2} Z`,
  }
}

/**
 * The connectors to draw for the selected pattern: the ones it requires, and the ones it unlocks.
 *
 * Only this one hop is drawn. A catalogue of forty-odd patterns has enough edges that showing them
 * all at once is noise, so the graph answers a question instead of decorating the screen.
 */
export function routeNearEdges(
  pos: Map<number, NodePosition>,
  selectedId: number | null,
  prerequisites: number[],
  dependents: number[],
  colW: number,
): BoardEdge[] {
  if (selectedId === null) return []

  const target = pos.get(selectedId)
  if (!target) return []

  const out: BoardEdge[] = []

  for (const id of prerequisites) {
    const from = pos.get(id)
    if (from) out.push(connector(from, target, colW))
  }

  for (const id of dependents) {
    const to = pos.get(id)
    if (to) out.push(connector(target, to, colW))
  }

  return out
}

/** Horizontal span covered by `ids`, for scrolling a selection into view. Null when none are placed. */
export function columnSpan(
  pos: Map<number, NodePosition>,
  ids: Iterable<number>,
  colW: number,
): { min: number; max: number } | null {
  const xs = [...ids].map((id) => pos.get(id)?.x).filter((x): x is number => x !== undefined)
  if (xs.length === 0) return null

  return { min: Math.min(...xs), max: Math.max(...xs) + colW }
}

/** The floating detail window (`w-70`) and the inset it sits at from the board's top-right corner. */
export const PANEL_W = 280
export const PANEL_INSET = 14
/** Horizontal strip the open window covers, and the slack the board grows by to get out from under it. */
export const PANEL_RESERVE = PANEL_W + PANEL_INSET * 2

/** Breathing room between the edge of the clear area and the column it just revealed. */
const SCROLL_PAD = 24

function clamp(value: number, min: number, max: number): number {
  return Math.min(max, Math.max(min, value))
}

export type ScrollInput = {
  pos: Map<number, NodePosition>
  colW: number
  selectedId: number | null
  /** The selection plus its direct neighbours, so a connector's far end is revealed too. */
  nearIds: Iterable<number>
  clientWidth: number
  /** The scroller's left padding, which offsets content coordinates from screen ones. */
  padLeft: number
  scrollLeft: number
}

/**
 * Where the board should scroll to once a pattern is selected.
 *
 * It tries to frame the whole 1-hop span, then enforces the one thing that is not negotiable: the
 * selected column ends up fully clear of the detail window. Framing the span alone is not enough —
 * a Tier 1 prerequisite stretches the span past the clear area, and the old heuristic then favoured
 * the start of the span and left the selected column back underneath the window.
 */
export function boardScrollLeft(input: ScrollInput): number {
  const { pos, colW, selectedId, nearIds, clientWidth, padLeft, scrollLeft } = input
  if (selectedId === null) return scrollLeft

  const selected = pos.get(selectedId)
  if (!selected) return scrollLeft

  // Content that stays clear of the window, in the board's own coordinates.
  const view = Math.max(colW, clientWidth - padLeft - PANEL_RESERVE)
  const span = columnSpan(pos, nearIds, colW)
  let left = scrollLeft

  if (span) {
    const width = span.max - span.min

    if (width + SCROLL_PAD * 2 <= view) left = span.min - (view - width) / 2
    else if (span.min < scrollLeft + SCROLL_PAD) left = span.min - SCROLL_PAD
    else if (span.max > scrollLeft + view) left = span.max - view + SCROLL_PAD
  }

  // Whatever the span asked for, the selected column comes out from under the window.
  left = clamp(left, selected.x + colW - view, selected.x)

  return Math.max(0, Math.round(left))
}
