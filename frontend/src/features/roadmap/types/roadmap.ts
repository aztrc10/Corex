import type { MemoryStrength, PatternTier, PatternTrack } from 'types/memory'

/** The caller's FSRS state for one node, trimmed to what the map needs to draw urgency. */
export type RoadmapNodeState = {
  strength: MemoryStrength
  /** Recall probability right now; null until the state has a stability. */
  retention: number | null
  next_review_due: string | null
  is_overdue: boolean
}

/** One pattern as a node on the roadmap, as `/user/roadmap` sends it. */
export type RoadmapNode = {
  id: number
  name: string
  slug: string
  tier: PatternTier
  track: PatternTrack
  sort_order: number
  description: string
  problems_count: number
  /** Null when the caller has never practiced this pattern. */
  state: RoadmapNodeState | null
}

/** A prerequisite edge: `pattern_id` requires `prerequisite_pattern_id`. */
export type RoadmapEdge = {
  pattern_id: number
  prerequisite_pattern_id: number
}

export type Roadmap = {
  nodes: RoadmapNode[]
  edges: RoadmapEdge[]
}
