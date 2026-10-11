import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

import CompetitiveGoalCard from '@/features/practice/components/CompetitiveGoalCard.vue'
import * as practiceService from '@/features/practice/services/practiceService'
import * as roadmapService from '@/features/roadmap/services/roadmapService'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { User } from '@/features/auth/services/authService'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'
import type { PatternTier } from 'types/memory'
import type { RatingReminder } from 'types/practice'

vi.mock('@/features/practice/services/practiceService')
vi.mock('@/features/roadmap/services/roadmapService')

const competitor: User = {
  id: 1,
  name: 'Ada Lovelace',
  username: null,
  email: 'ada@corex.app',
  role: 'user',
  has_completed_onboarding: true,
  practice: {
    goal: 'competitive',
    level: 'intermediate',
    platforms: ['codeforces'],
    ratings: { codeforces: 1400 },
    known_pattern_ids: [],
    target_tier: 2,
  },
  last_login_at: null,
  created_at: '2026-01-01T00:00:00.000000Z',
}

/** A competitive pattern of the tier, already firm (growing) or not practiced yet. */
function node(id: number, tier: PatternTier, firm: boolean): RoadmapNode {
  return {
    id,
    name: `Pattern ${id}`,
    slug: `pattern-${id}`,
    tier,
    track: 'competitive',
    sort_order: id,
    description: '',
    problems_count: 6,
    state: firm
      ? { strength: 'growing', retention: 0.9, next_review_due: '2026-10-20T06:00:00.000000Z', is_overdue: false }
      : null,
  }
}

function serveRoadmap(nodes: RoadmapNode[]) {
  vi.mocked(roadmapService.get).mockResolvedValue({
    data: { data: { nodes, edges: [] } },
  } as unknown as Awaited<ReturnType<typeof roadmapService.get>>)
}

async function mountCard(ratingCheck: RatingReminder[] = []) {
  const blank = { template: '<div />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/app/roadmap', name: 'roadmap', component: blank },
      { path: '/app/account', name: 'account', component: blank },
      { path: '/app/patterns/:pattern', name: 'patterns.show', component: blank },
    ],
  })
  const wrapper = mount(CompetitiveGoalCard, {
    props: { ratingCheck },
    global: { plugins: [router] },
  })
  await flushPromises()

  return wrapper
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  useAuthStore().user = structuredClone(competitor)
  // Tier 1: all 4 firm, reached. Tier 2: 1 of 3, two short. Tier 3 is past the target.
  serveRoadmap([
    ...[1, 2, 3, 4].map((id) => node(id, 1, true)),
    node(6, 2, true),
    node(7, 2, false),
    node(8, 2, false),
    node(9, 3, true),
  ])
  vi.mocked(practiceService.save).mockImplementation(async (profile) => ({
    data: { message: 'Perfil de práctica guardado.', data: { ...competitor, practice: profile } },
  }) as unknown as Awaited<ReturnType<typeof practiceService.save>>)
})

describe('CompetitiveGoalCard', () => {
  it('shows nothing outside the competitive goal', async () => {
    useAuthStore().user!.practice!.goal = 'general'

    const wrapper = await mountCard()

    expect(wrapper.text()).toBe('')
  })

  it('shows the target and how far each tier is, pointing at the one in progress', async () => {
    const wrapper = await mountCard()
    const [first, second] = wrapper.findAll('li')

    expect(wrapper.text()).toContain('Tu meta · Tier 2 · Núcleo')
    expect(first!.text()).toContain('4 de 4, alcanzado')
    expect(second!.text()).toContain('1/3 · faltan 2')
    expect(wrapper.get('a[href="/app/roadmap"]').text()).toContain('Ver roadmap')
  })

  it('says which strengths count, in the roadmap words', async () => {
    const wrapper = await mountCard()

    expect(wrapper.text()).toMatch(/Cuentan:\s+Creciendo\s+Sólido/)
  })

  it('names the next step: the pattern to review on its date, or to practice for the first time', async () => {
    serveRoadmap([
      node(1, 1, true),
      { ...node(2, 1, false), state: { strength: 'fragile', retention: 0.98, next_review_due: '2026-10-11T18:00:00.000000Z', is_overdue: false } },
      node(3, 2, false),
    ])
    const reviewing = await mountCard()

    expect(reviewing.text()).toMatch(/Repasa\s+Pattern 2\s*· 11 oct/)
    expect(reviewing.get('a[href="/app/patterns/pattern-2"]').text()).toBe('Pattern 2')

    serveRoadmap([node(1, 1, false), node(2, 1, false)])
    const starting = await mountCard()

    expect(starting.text()).toMatch(/Practica\s+Pattern 1/)
  })

  it('celebrates a target reached', async () => {
    serveRoadmap([node(1, 1, true), node(2, 2, true), node(3, 2, true), node(4, 3, false)])

    const wrapper = await mountCard()

    expect(wrapper.text()).toContain('Meta alcanzada')
    expect(wrapper.text()).not.toContain('Repasa')
  })

  it('asks for a rating when there is none', async () => {
    useAuthStore().user!.practice!.ratings = {}

    const wrapper = await mountCard()

    expect(wrapper.text()).toMatch(/Agrega tu rating de Codeforces o AtCoder en\s+Mi cuenta/)
  })

  it('reminds to check a rating that looks behind on the judge, and hides it once kept', async () => {
    const wrapper = await mountCard([
      { platform: 'codeforces', rating: 1400, above: 1600, solved_above: 4 },
    ])

    expect(wrapper.text()).toContain(
      'Resolviste 4 problemas de Codeforces de 1600 o más desde tu última actualización. ¿Tu rating sigue en 1400?',
    )
    const judge = wrapper.get('a[href="https://codeforces.com"]')
    expect(judge.attributes('rel')).toBe('noopener noreferrer')
    expect(judge.attributes('target')).toBe('_blank')

    await wrapper.findAll('button').find((button) => button.text() === 'Sigue igual')!.trigger('click')
    await flushPromises()

    expect(practiceService.save).toHaveBeenCalledWith(
      expect.objectContaining({ goal: 'competitive', ratings: { codeforces: 1400 } }),
    )
    expect(wrapper.text()).not.toContain('¿Tu rating sigue en 1400?')
  })
})
