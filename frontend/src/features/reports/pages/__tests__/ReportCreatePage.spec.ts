import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, shallowMount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

import * as problemService from '@/features/problems/services/problemService'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import ReportForm from '@/features/reports/components/ReportForm.vue'
import ReportCreatePage from '@/features/reports/pages/ReportCreatePage.vue'

vi.mock('@/features/problems/services/problemService')
vi.mock('@/features/reports/services/reportService')

async function renderAt(path: string) {
  const blank = { template: '<div />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/app/reports/new', name: 'reports.create', component: blank },
      { path: '/app/reports', name: 'reports', component: blank },
      { path: '/app', name: 'dashboard', component: blank },
    ],
  })
  await router.push(path)
  const wrapper = shallowMount(ReportCreatePage, { global: { plugins: [router] } })
  await flushPromises()

  return { wrapper, router }
}

describe('ReportCreatePage', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
    vi.mocked(problemService.list).mockResolvedValue({
      data: { data: [], meta: null },
    } as unknown as Awaited<ReturnType<typeof problemService.list>>)
    vi.mocked(problemService.listPatterns).mockResolvedValue({
      data: { data: [] },
    } as unknown as Awaited<ReturnType<typeof problemService.listPatterns>>)
  })

  it('opens with the catalog problem named in ?problem= already chosen', async () => {
    const problem = { id: 1, problem_name: 'Two Sum', slug: 'two-sum', patterns: [] }
    vi.mocked(problemService.show).mockResolvedValue({
      data: { data: problem },
    } as unknown as Awaited<ReturnType<typeof problemService.show>>)

    const { wrapper } = await renderAt('/app/reports/new?problem=two-sum')

    expect(problemService.show).toHaveBeenCalledWith('two-sum')
    expect(wrapper.getComponent(ReportForm).props('suggestedProblem')).toEqual(problem)
  })

  it('hands the link in ?url= to the form, to report outside the catalog', async () => {
    const { wrapper } = await renderAt(
      `/app/reports/new?url=${encodeURIComponent('https://codeforces.com/problemset/problem/1850/A')}`,
    )

    expect(wrapper.getComponent(ReportForm).props('presetUrl')).toBe(
      'https://codeforces.com/problemset/problem/1850/A',
    )
    expect(problemService.show).not.toHaveBeenCalled()
  })

  it('backs out to the dashboard when the dashboard sent the user', async () => {
    const { wrapper, router } = await renderAt('/app/reports/new?pattern=two-pointers&from=dashboard')

    expect(wrapper.getComponent(AppPageHeader).props('breadcrumbs')).toEqual([
      { label: 'Resumen', to: { name: 'dashboard' } },
      { label: 'Registrar intento' },
    ])
    wrapper.getComponent(ReportForm).vm.$emit('cancel')
    await flushPromises()

    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('backs out to the history otherwise', async () => {
    const { wrapper, router } = await renderAt('/app/reports/new?pattern=two-pointers')

    expect(wrapper.getComponent(AppPageHeader).props('breadcrumbs')).toEqual([])
    wrapper.getComponent(ReportForm).vm.$emit('cancel')
    await flushPromises()

    expect(router.currentRoute.value.name).toBe('reports')
  })
})
