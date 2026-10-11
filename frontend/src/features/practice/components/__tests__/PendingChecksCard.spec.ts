import { beforeEach, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import PendingChecksCard from '@/features/practice/components/PendingChecksCard.vue'
import * as roadmapService from '@/features/roadmap/services/roadmapService'
import { useRoadmapStore } from '@/features/roadmap/stores/roadmapStore'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

vi.mock('@/features/roadmap/services/roadmapService')

const twoPointers: RoadmapNode = {
  id: 1,
  name: 'Two Pointers',
  slug: 'two-pointers',
  tier: 1,
  track: 'both',
  sort_order: 0,
  description: '',
  problems_count: 8,
  state: null,
}

function serveRoadmap(nodes: RoadmapNode[]) {
  vi.mocked(roadmapService.get).mockResolvedValue({
    data: { data: { nodes, edges: [] } },
  } as unknown as Awaited<ReturnType<typeof roadmapService.get>>)
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  serveRoadmap([twoPointers])
})

it('opens the report form on the declared pattern, saying the dashboard sent the user', async () => {
  useAuthStore().user = {
    id: 1,
    name: 'Ada Lovelace',
    username: null,
    email: 'ada@corex.app',
    role: 'user',
    has_completed_onboarding: true,
    practice: {
      goal: 'general',
      level: 'advanced',
      platforms: ['codeforces'],
      ratings: {},
      known_pattern_ids: [1],
    },
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }
  const blank = { template: '<div />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/app', name: 'dashboard', component: blank },
      { path: '/app/reports/new', name: 'reports.create', component: blank },
      { path: '/app/roadmap', name: 'roadmap', component: blank },
    ],
  })

  const wrapper = mount(PendingChecksCard, { global: { plugins: [router] } })
  await flushPromises()

  const link = wrapper.findAll('a').find((a) => a.text().includes('Two Pointers'))
  expect(link?.attributes('href')).toBe('/app/reports/new?pattern=two-pointers&from=dashboard')
})

it('reloads on every visit, so a pattern reported since the last one leaves the list', async () => {
  useAuthStore().user = {
    id: 1,
    name: 'Ada Lovelace',
    username: null,
    email: 'ada@corex.app',
    role: 'user',
    has_completed_onboarding: true,
    practice: { goal: 'general', level: 'advanced', platforms: ['leetcode'], ratings: {}, known_pattern_ids: [1] },
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }
  const roadmap = useRoadmapStore()
  roadmap.status = 'ok'
  roadmap.nodes = [twoPointers]
  serveRoadmap([
    {
      ...twoPointers,
      state: { strength: 'growing', retention: 1, next_review_due: '2026-10-19T06:00:00.000000Z', is_overdue: false },
    },
  ])

  const wrapper = mount(PendingChecksCard)
  await flushPromises()

  expect(roadmapService.get).toHaveBeenCalledTimes(1)
  expect(wrapper.text()).not.toContain('Two Pointers')
})
