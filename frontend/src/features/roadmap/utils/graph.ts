import type { RoadmapEdge, RoadmapNode } from '@/features/roadmap/types/roadmap'

/** Adjacency in both directions: what a pattern requires, and what it unlocks. */
export type RoadmapGraph = {
  /** pattern id -> ids of the patterns it directly requires. */
  prerequisites: Map<number, number[]>
  /** pattern id -> ids of the patterns that directly require it. */
  dependents: Map<number, number[]>
}

export function buildGraph(nodes: RoadmapNode[], edges: RoadmapEdge[]): RoadmapGraph {
  const prerequisites = new Map<number, number[]>()
  const dependents = new Map<number, number[]>()

  for (const node of nodes) {
    prerequisites.set(node.id, [])
    dependents.set(node.id, [])
  }

  for (const edge of edges) {
    prerequisites.get(edge.pattern_id)?.push(edge.prerequisite_pattern_id)
    dependents.get(edge.prerequisite_pattern_id)?.push(edge.pattern_id)
  }

  return { prerequisites, dependents }
}

/**
 * A node is blocked when the caller has not practiced it yet AND at least one of its
 * prerequisites has not been practiced either — a locked node, not merely an unpracticed one.
 */
export function isBlocked(
  node: RoadmapNode,
  graph: RoadmapGraph,
  byId: Map<number, RoadmapNode>,
): boolean {
  if (node.state !== null) return false

  const prerequisites = graph.prerequisites.get(node.id) ?? []

  return prerequisites.some((id) => byId.get(id)?.state === null)
}
