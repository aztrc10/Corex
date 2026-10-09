import { beforeEach, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

import { useAuthStore } from '@/features/auth/stores/authStore'
import PendingChecksCard from '@/features/practice/components/PendingChecksCard.vue'
import { useRoadmapStore } from '@/features/roadmap/stores/roadmapStore'

beforeEach(() => {
  setActivePinia(createPinia())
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
      goal: 'both',
      level: 'advanced',
      platforms: ['codeforces'],
      ratings: {},
      known_pattern_ids: [1],
    },
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }
  const roadmap = useRoadmapStore()
  roadmap.status = 'ok'
  roadmap.nodes = [
    {
      id: 1,
      name: 'Two Pointers',
      slug: 'two-pointers',
      tier: 1,
      track: 'both',
      sort_order: 0,
      description: '',
      problems_count: 8,
      state: null,
    },
  ]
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

  const link = wrapper.findAll('a').find((a) => a.text().includes('Two Pointers'))
  expect(link?.attributes('href')).toBe('/app/reports/new?pattern=two-pointers&from=dashboard')
})

