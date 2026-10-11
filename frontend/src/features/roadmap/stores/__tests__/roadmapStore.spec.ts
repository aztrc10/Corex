import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

import * as roadmapService from '@/features/roadmap/services/roadmapService'
import { useAuthStore } from '@/features/auth/stores/authStore'
import { useRoadmapStore } from '@/features/roadmap/stores/roadmapStore'
import type { Roadmap, RoadmapNode } from '@/features/roadmap/types/roadmap'
import type { PracticeGoal } from 'types/practice'

vi.mock('@/features/roadmap/services/roadmapService')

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

function respondWith(roadmap: Roadmap) {
  vi.mocked(roadmapService.get).mockResolvedValue({
    data: { data: roadmap },
  } as Awaited<ReturnType<typeof roadmapService.get>>)
}

const practiced: RoadmapNode['state'] = {
  strength: 'solid',
  retention: 0.9,
  next_review_due: '2026-09-30T10:00:00.000000Z',
  is_overdue: false,
}

const fragile: RoadmapNode['state'] = { ...practiced, strength: 'fragile', retention: 0.6 }
const overdue: RoadmapNode['state'] = { ...practiced, is_overdue: true }

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
})

/** Signs in a user whose practice profile has this goal and these declared patterns. */
function practising(goal: PracticeGoal, known: number[] = [], targetTier: number | null = null) {
  useAuthStore().user = {
    id: 1,
    name: 'Ada Lovelace',
    username: null,
    email: 'ada@corex.app',
    role: 'user',
    has_completed_onboarding: true,
    practice: {
      goal,
      level: 'advanced',
      platforms: ['codeforces'],
      ratings: {},
      known_pattern_ids: known,
      target_tier: targetTier,
    },
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }
}

describe('roadmapStore (practice goal)', () => {
  it('shows the patterns of the goal, plus any already practiced or declared known', async () => {
    practising('interview', [4])
    respondWith({
      nodes: [
        node(1, { track: 'interview' }),
        node(2, { track: 'both' }),
        node(3, { track: 'competitive', state: practiced }),
        node(4, { track: 'competitive' }),
        node(5, { track: 'competitive' }),
      ],
      edges: [],
    })
    const store = useRoadmapStore()

    await store.load()

    expect(store.hasScopeChoice).toBe(true)
    expect(store.scopedNodes.map((item) => item.id)).toEqual([1, 2, 3, 4])
  })

  it('shows the whole catalogue once the scope is widened, or without a profile', async () => {
    practising('competitive')
    respondWith({ nodes: [node(1, { track: 'interview' }), node(2, { track: 'competitive' })], edges: [] })
    const store = useRoadmapStore()
    await store.load()

    store.setScope('all')

    expect(store.scopedNodes.map((item) => item.id)).toEqual([1, 2])

    useAuthStore().user!.practice = null
    store.setScope('mine')

    expect(store.hasScopeChoice).toBe(false)
    expect(store.scopedNodes.map((item) => item.id)).toEqual([1, 2])
  })

  it('shows the interview catalogue to someone improving their logic', async () => {
    practising('general')
    respondWith({
      nodes: [
        node(1, { track: 'interview' }),
        node(2, { track: 'both' }),
        node(3, { track: 'competitive' }),
      ],
      edges: [],
    })
    const store = useRoadmapStore()

    await store.load()

    expect(store.hasScopeChoice).toBe(true)
    expect(store.scopedNodes.map((item) => item.id)).toEqual([1, 2])
  })

  it('stops a competitive goal at its target tier, keeping what was already practiced', async () => {
    practising('competitive', [], 3)
    respondWith({
      nodes: [
        node(1, { track: 'both', tier: 3 }),
        node(2, { track: 'competitive', tier: 4 }),
        node(3, { track: 'competitive', tier: 5, state: practiced }),
      ],
      edges: [],
    })
    const store = useRoadmapStore()

    await store.load()

    expect(store.scopedNodes.map((item) => item.id)).toEqual([1, 3])
  })

  it('unlocks the patterns that depend on one declared known', async () => {
    practising('general', [1])
    respondWith({
      nodes: [node(1), node(2), node(3)],
      edges: [
        { pattern_id: 2, prerequisite_pattern_id: 1 },
        { pattern_id: 3, prerequisite_pattern_id: 2 },
      ],
    })
    const store = useRoadmapStore()

    await store.load()

    expect([...store.blockedIds]).toEqual([3])
    expect(store.neighbours(2).unmet).toBe(0)
  })

  it('lists the declared patterns still to be checked in learning order', async () => {
    practising('general', [3, 1, 2])
    respondWith({
      nodes: [
        node(1, { tier: 2, sort_order: 0 }),
        node(2, { tier: 1, sort_order: 5, state: practiced }),
        node(3, { tier: 1, sort_order: 1 }),
      ],
      edges: [],
    })
    const store = useRoadmapStore()

    await store.load()

    expect(store.pendingChecks.map((item) => item.id)).toEqual([3, 1])
  })

  it('asks to check only the declared patterns of the current goal, keeping the rest declared', async () => {
    practising('competitive', [1, 2])
    respondWith({
      nodes: [node(1, { track: 'interview' }), node(2, { track: 'competitive' })],
      edges: [],
    })
    const store = useRoadmapStore()

    await store.load()

    expect(store.pendingChecks.map((item) => item.id)).toEqual([2])
    expect(store.knownIds.has(1)).toBe(true)
  })

  it('widens the scope when a jump lands on a pattern outside the goal', async () => {
    practising('interview')
    respondWith({ nodes: [node(1, { track: 'interview' }), node(2, { track: 'competitive' })], edges: [] })
    const store = useRoadmapStore()
    await store.load()

    store.jumpTo(2)

    expect(store.scope).toBe('all')
    expect(store.selectedId).toBe(2)
  })
})

describe('roadmapStore', () => {
  it('loads nodes and edges', async () => {
    respondWith({
      nodes: [node(1), node(2)],
      edges: [{ pattern_id: 2, prerequisite_pattern_id: 1 }],
    })
    const store = useRoadmapStore()

    await store.load()

    expect(store.status).toBe('ok')
    expect(store.nodes).toHaveLength(2)
    expect(store.edges).toHaveLength(1)
  })

  it('keeps an error message when the roadmap cannot be loaded', async () => {
    vi.mocked(roadmapService.get).mockRejectedValue(new Error('network down'))
    const store = useRoadmapStore()

    await store.load()

    expect(store.status).toBe('error')
    expect(store.error).not.toBe('')
    expect(store.nodes).toEqual([])
  })

  it('reports an empty catalogue as empty, not an error', async () => {
    respondWith({ nodes: [], edges: [] })
    const store = useRoadmapStore()

    await store.load()

    expect(store.isEmpty).toBe(true)
  })

  it('stays empty while a revisit reloads an empty catalogue', async () => {
    respondWith({ nodes: [], edges: [] })
    const store = useRoadmapStore()
    await store.load()
    vi.mocked(roadmapService.get).mockReturnValueOnce(new Promise(() => {}))

    void store.load()

    expect(store.status).toBe('loading')
    expect(store.isEmpty).toBe(true)
  })

  it('is not empty before the first answer', () => {
    vi.mocked(roadmapService.get).mockReturnValueOnce(new Promise(() => {}))
    const store = useRoadmapStore()

    void store.load()

    expect(store.isEmpty).toBe(false)
  })

  it('toggles selection on repeated clicks', async () => {
    respondWith({ nodes: [node(1)], edges: [] })
    const store = useRoadmapStore()
    await store.load()

    store.select(1)
    expect(store.selectedId).toBe(1)

    store.select(1)
    expect(store.selectedId).toBeNull()
  })

  it('lights only the selected pattern and its direct neighbours, not the whole chain', async () => {
    // 1 -> 2 -> 3: selecting 2 must not pull 3's own dependents or 1's prerequisites in.
    respondWith({
      nodes: [node(1), node(2), node(3), node(4)],
      edges: [
        { pattern_id: 2, prerequisite_pattern_id: 1 },
        { pattern_id: 3, prerequisite_pattern_id: 2 },
        { pattern_id: 4, prerequisite_pattern_id: 3 },
      ],
    })
    const store = useRoadmapStore()
    await store.load()

    store.select(2)

    expect(store.nearIds).toEqual(new Set([2, 1, 3]))
    expect(store.nearIds.has(4)).toBe(false)
  })

  it('has nothing lit while no pattern is selected', async () => {
    respondWith({ nodes: [node(1)], edges: [] })
    const store = useRoadmapStore()
    await store.load()

    expect(store.nearIds).toEqual(new Set())
    expect(store.selectedPrerequisiteIds).toEqual([])
    expect(store.selectedDependentIds).toEqual([])
  })

  it('marks a node blocked when unpracticed with an unpracticed prerequisite', async () => {
    respondWith({
      nodes: [node(1), node(2)],
      edges: [{ pattern_id: 2, prerequisite_pattern_id: 1 }],
    })
    const store = useRoadmapStore()
    await store.load()

    expect(store.blockedIds).toEqual(new Set([2]))
  })

  it('does not block a node once its prerequisites are practiced', async () => {
    respondWith({
      nodes: [node(1, { state: practiced }), node(2)],
      edges: [{ pattern_id: 2, prerequisite_pattern_id: 1 }],
    })
    const store = useRoadmapStore()
    await store.load()

    expect(store.blockedIds).toEqual(new Set())
  })

  it('clears a stale selection when a reload drops that node', async () => {
    respondWith({ nodes: [node(1)], edges: [] })
    const store = useRoadmapStore()
    await store.load()
    store.select(1)

    respondWith({ nodes: [node(2)], edges: [] })
    await store.load()

    expect(store.selectedId).toBeNull()
  })

  it('counts practiced and overdue patterns for the subtitle', async () => {
    respondWith({
      nodes: [node(1, { state: practiced }), node(2, { state: overdue }), node(3)],
      edges: [],
    })
    const store = useRoadmapStore()
    await store.load()

    expect(store.practicedCount).toBe(2)
    expect(store.overdueCount).toBe(1)
  })

  it('narrows the visible patterns by filter', async () => {
    respondWith({
      nodes: [
        node(1, { name: 'Sliding Window', state: practiced }),
        node(2, { name: 'Two Pointers', state: fragile }),
        node(3, { name: 'Sliding Puzzle' }),
      ],
      edges: [],
    })
    const store = useRoadmapStore()
    await store.load()

    store.setFilter('fragile')
    expect(store.visibleNodes.map((n) => n.id)).toEqual([2])

    store.setFilter('none')
    expect(store.visibleNodes.map((n) => n.id)).toEqual([3])

    store.setFilter('all')
    expect(store.visibleNodes.map((n) => n.id)).toEqual([1, 2, 3])
  })

  it('counts every filter regardless of which one is active', async () => {
    respondWith({
      nodes: [
        node(1, { name: 'Sliding Window', state: practiced }),
        node(2, { name: 'Two Pointers', state: fragile }),
        node(3, { name: 'Sliding Puzzle' }),
      ],
      edges: [],
    })
    const store = useRoadmapStore()
    await store.load()

    store.setFilter('solid')

    expect(store.counts.all).toBe(3)
    expect(store.counts.solid).toBe(1)
    expect(store.counts.none).toBe(1)
    expect(store.counts.fragile).toBe(1)
  })

  it('drops a selection the new filter hides, rather than describing an absent pattern', async () => {
    respondWith({
      nodes: [node(1, { name: 'Sliding Window', state: practiced }), node(2, { name: 'Trie' })],
      edges: [],
    })
    const store = useRoadmapStore()
    await store.load()

    store.select(1)
    store.setFilter('none')

    expect(store.selectedId).toBeNull()
  })

  it('keeps a selection the new filter still shows', async () => {
    respondWith({
      nodes: [node(1, { name: 'Sliding Window', state: practiced }), node(2, { name: 'Trie' })],
      edges: [],
    })
    const store = useRoadmapStore()
    await store.load()

    store.select(1)
    store.setFilter('solid')

    expect(store.selectedId).toBe(1)
  })

  it('falls back to the first tier that exists', async () => {
    respondWith({ nodes: [node(1, { tier: 2 }), node(2, { tier: 3 })], edges: [] })
    const store = useRoadmapStore()
    await store.load()

    expect(store.tiers).toEqual([2, 3])
    expect(store.activeTier).toBe(2)

    store.setTier(3)
    expect(store.activeTier).toBe(3)

    // A tier that vanished from the catalogue must not strand the phone on an empty screen.
    store.setTier(9)
    expect(store.activeTier).toBe(2)
  })

  it('shows only the visible patterns of the active tier', async () => {
    respondWith({
      nodes: [node(1, { tier: 1, state: fragile }), node(2, { tier: 1 }), node(3, { tier: 2 })],
      edges: [],
    })
    const store = useRoadmapStore()
    await store.load()

    store.setFilter('fragile')

    expect(store.visibleInTier.map((n) => n.id)).toEqual([1])
  })

  it('jumps to a pattern by switching tier and clearing the filters that would hide it', async () => {
    respondWith({
      nodes: [node(1, { tier: 1, state: fragile }), node(2, { tier: 3, state: practiced })],
      edges: [],
    })
    const store = useRoadmapStore()
    await store.load()

    store.setFilter('fragile')
    store.jumpTo(2)

    expect(store.selectedId).toBe(2)
    expect(store.activeTier).toBe(3)
    expect(store.filter).toBe('all')
    expect(store.visibleInTier.map((n) => n.id)).toEqual([2])
  })

  it('ignores a jump to a pattern that is not in the catalogue', async () => {
    respondWith({ nodes: [node(1)], edges: [] })
    const store = useRoadmapStore()
    await store.load()

    store.jumpTo(99)

    expect(store.selectedId).toBeNull()
  })

  it('counts a pattern neighbours, separating the prerequisites still unpracticed', async () => {
    respondWith({
      nodes: [node(1, { state: practiced }), node(2), node(3), node(4)],
      edges: [
        { pattern_id: 3, prerequisite_pattern_id: 1 },
        { pattern_id: 3, prerequisite_pattern_id: 2 },
        { pattern_id: 4, prerequisite_pattern_id: 3 },
      ],
    })
    const store = useRoadmapStore()
    await store.load()

    expect(store.neighbours(3)).toEqual({ prerequisites: 2, dependents: 1, unmet: 1 })
  })
})
