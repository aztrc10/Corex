import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

import PracticeSetupPage from '@/features/practice/pages/PracticeSetupPage.vue'
import * as practiceService from '@/features/practice/services/practiceService'
import * as roadmapService from '@/features/roadmap/services/roadmapService'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { User } from '@/features/auth/services/authService'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

vi.mock('@/features/practice/services/practiceService')
vi.mock('@/features/roadmap/services/roadmapService')

enableAutoUnmount(afterEach)

const user: User = {
  id: 1,
  name: 'Ada Lovelace',
  username: null,
  email: 'ada@corex.app',
  role: 'user',
  has_completed_onboarding: false,
  practice: null,
  last_login_at: null,
  created_at: '2026-01-01T00:00:00.000000Z',
}

function node(id: number, name: string, track: RoadmapNode['track']): RoadmapNode {
  return { id, name, slug: `pattern-${id}`, tier: 1, track, sort_order: id, description: '', problems_count: 6, state: null }
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  useAuthStore().user = { ...user }
  vi.mocked(practiceService.save).mockImplementation(async (profile) => ({
    data: { message: 'Perfil de práctica guardado.', data: { ...user, practice: profile } },
  }) as unknown as Awaited<ReturnType<typeof practiceService.save>>)
  vi.mocked(roadmapService.get).mockResolvedValue({
    data: {
      data: {
        nodes: [
          node(1, 'Linked List Manipulation', 'interview'),
          node(2, 'Two Pointers', 'both'),
          node(3, 'Segment Tree', 'competitive'),
        ],
        edges: [],
      },
    },
  } as unknown as Awaited<ReturnType<typeof roadmapService.get>>)
})

async function mountPage(query = '') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/app', name: 'dashboard', component: { template: '<div />' } },
      { path: '/app/roadmap', name: 'roadmap', component: { template: '<div />' } },
      { path: '/app/setup', name: 'practice.setup', component: PracticeSetupPage },
    ],
  })
  await router.push(`/app/setup${query}`)
  await router.isReady()
  const wrapper = mount(PracticeSetupPage, { global: { plugins: [router] } })

  return { wrapper, router }
}

async function answer(wrapper: Awaited<ReturnType<typeof mountPage>>['wrapper'], goal: string, level: string) {
  for (const label of [goal, level]) {
    const option = wrapper.findAll('label').find((item) => item.text().startsWith(label))
    await option!.get('input').setValue(true)
  }
  await wrapper.get('form').trigger('submit')
  await flushPromises()
}

describe('PracticeSetupPage', () => {
  it('saves a beginner at once, with nothing declared, and opens the summary', async () => {
    const { wrapper, router } = await mountPage()

    await answer(wrapper, 'Entrevistas', 'Empezando')

    expect(practiceService.save).toHaveBeenCalledWith({
      goal: 'interview',
      level: 'beginner',
      platforms: ['leetcode'],
      ratings: {},
      known_pattern_ids: [],
    })
    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('asks someone with experience which patterns of their goal they know, then saves them', async () => {
    const { wrapper, router } = await mountPage('?redirect=/app/roadmap')

    await answer(wrapper, 'Programación competitiva', 'Avanzado')

    expect(wrapper.get('h1').text()).toBe('¿Qué patrones ya dominas?')
    expect(wrapper.text()).not.toContain('Linked List Manipulation')
    const twoPointers = wrapper.findAll('label').find((item) => item.text() === 'Two Pointers')
    await twoPointers!.get('input').setValue(true)
    await wrapper.findAll('button').find((item) => item.text() === 'Guardar y empezar')!.trigger('click')
    await flushPromises()

    expect(practiceService.save).toHaveBeenCalledWith(
      expect.objectContaining({ goal: 'competitive', level: 'advanced', known_pattern_ids: [2] }),
    )
    expect(router.currentRoute.value.fullPath).toBe('/app/roadmap')
  })

  it('warns that the known patterns can only be chosen now', async () => {
    const { wrapper } = await mountPage()

    await answer(wrapper, 'Programación competitiva', 'Avanzado')

    expect(wrapper.text()).toContain('Elige con cuidado: solo puedes marcarlos ahora.')
    expect(wrapper.text()).toContain('no agregar más patrones que dominas')
  })

  it('stays on the setup and shows why when the profile cannot be saved', async () => {
    vi.mocked(practiceService.save).mockRejectedValue({
      response: { status: 503, data: { detail: 'El servicio no está disponible.' } },
    })
    const { wrapper, router } = await mountPage()

    await answer(wrapper, 'Entrevistas', 'Empezando')

    expect(router.currentRoute.value.name).toBe('practice.setup')
    expect(wrapper.text()).toContain('El servicio no está disponible.')
  })
})
