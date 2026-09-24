import type { Tone } from '@/shared/utils/tone'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

export type RoadmapFilterKey = 'all' | 'due' | 'fragile' | 'growing' | 'solid' | 'none'

export type RoadmapFilter = {
  key: RoadmapFilterKey
  label: string
  /** `hidden` draws no dot, `dashed` the unpracticed outline; a tone draws that tone's fill. */
  dot: Tone | 'hidden' | 'dashed'
}

/**
 * Colors follow `ROADMAP_STRENGTH_TONE`, not the app-wide scale: `growing` is blue here. `due` is
 * not a strength at all — it borrows the fragile red because it asks for the same thing, action now.
 */
export const BOARD_FILTERS: RoadmapFilter[] = [
  { key: 'all', label: 'Todos', dot: 'hidden' },
  { key: 'due', label: 'Por repasar', dot: 'danger' },
  { key: 'fragile', label: 'Frágiles', dot: 'danger' },
  { key: 'growing', label: 'Creciendo', dot: 'telemetry' },
  { key: 'solid', label: 'Sólidos', dot: 'success' },
  { key: 'none', label: 'Sin practicar', dot: 'dashed' },
]

const LIST_KEYS: RoadmapFilterKey[] = ['all', 'due', 'fragile', 'none']

/** The phone carries four of the six — the ones that answer "what should I do now?". */
export const LIST_FILTERS: RoadmapFilter[] = BOARD_FILTERS.filter((filter) =>
  LIST_KEYS.includes(filter.key),
)

export function matchesFilter(node: RoadmapNode, filter: RoadmapFilterKey): boolean {
  if (filter === 'all') return true
  if (filter === 'due') return node.state?.is_overdue === true
  if (filter === 'none') return node.state === null

  return node.state?.strength === filter
}

/**
 * How many patterns each filter would show. Counted against the whole catalogue, not the active
 * filter, so the chips stay a map of where else to go rather than a reflection of where you are.
 */
export function filterCounts(nodes: RoadmapNode[]): Record<RoadmapFilterKey, number> {
  const counts = {} as Record<RoadmapFilterKey, number>

  for (const { key } of BOARD_FILTERS) {
    counts[key] = nodes.filter((node) => matchesFilter(node, key)).length
  }

  return counts
}
