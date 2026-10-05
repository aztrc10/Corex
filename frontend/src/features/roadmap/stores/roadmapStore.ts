import { defineStore } from 'pinia'

import { normalizeApiError } from '@/shared/utils/http'
import { isKnownEmpty, queryKey } from '@/shared/utils/query'
import { buildGraph, isBlocked, type RoadmapGraph } from '@/features/roadmap/utils/graph'
import {
  filterCounts,
  matchesFilter,
  type RoadmapFilterKey,
} from '@/features/roadmap/utils/filters'
import type { NeighbourCounts } from '@/features/roadmap/utils/labels'
import * as roadmapService from '@/features/roadmap/services/roadmapService'
import type { RoadmapEdge, RoadmapNode } from '@/features/roadmap/types/roadmap'

type Status = 'idle' | 'loading' | 'ok' | 'error'

/** The roadmap takes no params: every load is the same query. */
const ROADMAP_QUERY = queryKey({})

/** The catalogue map: every pattern, its prerequisites, and the caller's memory state on each. */
export const useRoadmapStore = defineStore('roadmap', {
  state: () => ({
    status: 'idle' as Status,
    nodes: [] as RoadmapNode[],
    edges: [] as RoadmapEdge[],
    error: '',
    answeredFor: null as string | null,
    /** Clicked pattern; stays focused until cleared. */
    selectedId: null as number | null,
    filter: 'all' as RoadmapFilterKey,
    /** Which tier the phone is showing. The board shows every tier at once and ignores it. */
    tier: null as number | null,
  }),
  getters: {
    byId(): Map<number, RoadmapNode> {
      return new Map(this.nodes.map((node) => [node.id, node]))
    },
    graph(): RoadmapGraph {
      return buildGraph(this.nodes, this.edges)
    },
    blockedIds(): Set<number> {
      const graph = this.graph
      const byId = this.byId

      return new Set(
        this.nodes.filter((node) => isBlocked(node, graph, byId)).map((node) => node.id),
      )
    },
    tiers(): number[] {
      return [...new Set(this.nodes.map((node) => node.tier))].sort((a, b) => a - b)
    },
    /** The phone's tier, corrected to one that exists — the catalogue decides, not the state. */
    activeTier(): number | null {
      const tiers = this.tiers
      if (tiers.length === 0) return null

      return this.tier !== null && tiers.includes(this.tier) ? this.tier : (tiers[0] ?? null)
    },
    visibleNodes(): RoadmapNode[] {
      return this.nodes.filter((node) => matchesFilter(node, this.filter))
    },
    /** Visible patterns of the tier the phone is on. */
    visibleInTier(): RoadmapNode[] {
      const tier = this.activeTier

      return tier === null ? [] : this.visibleNodes.filter((node) => node.tier === tier)
    },
    counts(): Record<RoadmapFilterKey, number> {
      return filterCounts(this.nodes)
    },
    selectedNode(): RoadmapNode | null {
      return this.selectedId === null ? null : (this.byId.get(this.selectedId) ?? null)
    },
    /** Ids of the selected pattern's direct prerequisites, in catalogue order. */
    selectedPrerequisiteIds(): number[] {
      return this.selectedId === null ? [] : (this.graph.prerequisites.get(this.selectedId) ?? [])
    },
    /** Ids of the patterns the selected one directly unlocks. */
    selectedDependentIds(): number[] {
      return this.selectedId === null ? [] : (this.graph.dependents.get(this.selectedId) ?? [])
    },
    /**
     * The selected pattern and its immediate neighbours — one hop, not the transitive chain. Only
     * these stay lit; everything else dims, which is what makes a dense board readable.
     */
    nearIds(): Set<number> {
      if (this.selectedId === null) return new Set()

      return new Set([
        this.selectedId,
        ...this.selectedPrerequisiteIds,
        ...this.selectedDependentIds,
      ])
    },
    /** How many patterns a given pattern needs, unlocks, and still lacks. */
    neighbours(): (id: number) => NeighbourCounts {
      const graph = this.graph
      const byId = this.byId

      return (id: number) => {
        const prerequisites = graph.prerequisites.get(id) ?? []

        return {
          prerequisites: prerequisites.length,
          dependents: (graph.dependents.get(id) ?? []).length,
          unmet: prerequisites.filter((prerequisiteId) => byId.get(prerequisiteId)?.state === null)
            .length,
        }
      }
    },
    isEmpty(): boolean {
      return isKnownEmpty(
        { status: this.status, items: this.nodes, answeredFor: this.answeredFor },
        ROADMAP_QUERY,
      )
    },
    practicedCount(): number {
      return this.nodes.filter((node) => node.state !== null).length
    },
    overdueCount(): number {
      return this.nodes.filter((node) => node.state?.is_overdue).length
    },
  },
  actions: {
    async load() {
      this.status = 'loading'
      this.error = ''
      try {
        const { data } = await roadmapService.get()
        this.nodes = data.data?.nodes ?? []
        this.edges = data.data?.edges ?? []
        this.answeredFor = ROADMAP_QUERY
        // Keep the selection only if it still resolves to a node in the fresh graph.
        if (this.selectedId !== null && !this.nodes.some((node) => node.id === this.selectedId)) {
          this.selectedId = null
        }
        this.status = 'ok'
      } catch (error) {
        this.error = normalizeApiError(error, 'No pudimos cargar el roadmap.').detail
        this.status = 'error'
      }
    },

    select(id: number) {
      this.selectedId = this.selectedId === id ? null : id
    },

    clearSelection() {
      this.selectedId = null
    },

    /**
     * Changing the filter drops a selection it now hides: the detail must not keep describing a
     * pattern that has left the board, with every remaining pill dimmed around nothing.
     */
    setFilter(filter: RoadmapFilterKey) {
      this.filter = filter
      if (this.selectedId === null) return
      if (!this.visibleNodes.some((node) => node.id === this.selectedId)) this.selectedId = null
    },

    setTier(tier: number) {
      this.tier = tier
    },

    resetFilters() {
      this.filter = 'all'
    },

    /**
     * Follow a dependency: open that pattern and take the phone to its tier. Filters are cleared
     * on the way, because the target may well be one the active filter hides — the tap promised to
     * show it, so nothing may silently swallow it.
     */
    jumpTo(id: number) {
      const target = this.byId.get(id)
      if (!target) return

      this.resetFilters()
      this.tier = target.tier
      this.selectedId = id
    },
  },
})
