import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'

import ReportForm from '@/features/reports/components/ReportForm.vue'
import * as reportService from '@/features/reports/services/reportService'
import { useReportFormStore } from '@/features/reports/stores/reportFormStore'
import type { ProblemOption } from '@/features/reports/types/reports'
import type { PatternSummary } from 'types/memory'

vi.mock('@/features/reports/services/reportService')

const unionFind: PatternSummary = {
  id: 7,
  pattern_name: 'Union-Find',
  slug: 'union-find',
  tier: 3,
}
const graphs: PatternSummary = { id: 9, pattern_name: 'BFS / DFS', slug: 'bfs-dfs', tier: 1 }

function problem(id: number, patterns: PatternSummary[]): ProblemOption {
  return {
    id,
    problem_name: `Problema ${id}`,
    slug: `problema-${id}`,
    url: `https://example.test/${id}`,
    difficulty: 'medium',
    patterns,
  } as ProblemOption
}

function mountForm(props: Record<string, unknown> = {}) {
  return mount(ReportForm, { props, global: { stubs: { RouterLink: true } } })
}

/** Heading text of every numbered step currently on screen, e.g. ['01', '02', '03']. */
function stepNumbers(wrapper: ReturnType<typeof mountForm>): string[] {
  return wrapper
    .findAll('h2')
    .map((heading) => /^\d{2}/.exec(heading.text().trim())?.[0])
    .filter((value): value is string => value !== undefined)
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  vi.mocked(reportService.listProblems).mockResolvedValue({
    data: { data: [], meta: null },
  } as unknown as Awaited<ReturnType<typeof reportService.listProblems>>)
})

describe('ReportForm with a settled pattern', () => {
  it('shows the pattern as context and drops the step that would ask for it', () => {
    const wrapper = mountForm({ lockedPattern: unionFind })

    expect(wrapper.text()).toContain('Union-Find')
    expect(wrapper.text()).not.toContain('¿Bajo qué patrón lo practicaste?')
    expect(stepNumbers(wrapper)).toEqual(['01', '02', '03'])
  })

  it('still asks, and still numbers to four, when no pattern is settled', () => {
    const wrapper = mountForm()

    expect(wrapper.text()).toContain('¿Bajo qué patrón lo practicaste?')
    expect(stepNumbers(wrapper)).toEqual(['01', '02', '03', '04'])
  })

  // The reported bug: "Elegir otro" dropped the pattern along with the problem and dumped the
  // user in the whole catalogue.
  it('keeps the pattern when swapping the problem, and narrows the catalogue to it', async () => {
    const form = useReportFormStore()
    const search = vi.spyOn(form, 'searchProblems').mockResolvedValue()
    const wrapper = mountForm({
      lockedPattern: unionFind,
      suggestedProblem: problem(1, [unionFind]),
    })

    const swap = wrapper
      .findAll('button')
      .find((button) => button.text() === 'Elegir otro problema')
    await swap!.trigger('click')

    expect(search).toHaveBeenCalledWith(
      expect.objectContaining({ pattern: 'union-find', problem_name: '', difficulty: '', page: 1 }),
    )
    // The pattern survives: still on screen, still no step asking for it.
    expect(wrapper.text()).toContain('Union-Find')
    expect(stepNumbers(wrapper)).toEqual(['01', '02', '03'])
  })

  it('counts a problem under the settled pattern even when it belongs to several', async () => {
    const form = useReportFormStore()
    const submit = vi.spyOn(form, 'submit').mockResolvedValue(true)
    const wrapper = mountForm({
      lockedPattern: unionFind,
      // Two patterns: without the lock this would have forced a choice in step 02.
      suggestedProblem: problem(1, [graphs, unionFind]),
    })

    // BaseRadioCards renders a visually hidden radio inside each label.
    const solved = wrapper.find('input[type="radio"][value="solved"]')
    await solved.setValue()
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(submit).toHaveBeenCalledWith(
      expect.objectContaining({ problem_id: 1, pattern_id: unionFind.id }),
      expect.objectContaining({ id: unionFind.id }),
    )
  })

  it('brings the step back on "Cambiar" without losing the chosen problem', async () => {
    const form = useReportFormStore()
    const search = vi.spyOn(form, 'searchProblems').mockResolvedValue()
    const wrapper = mountForm({
      lockedPattern: unionFind,
      suggestedProblem: problem(1, [graphs, unionFind]),
    })

    const change = wrapper.findAll('button').find((button) => button.text() === 'Cambiar')
    await change!.trigger('click')

    expect(wrapper.text()).toContain('¿Bajo qué patrón lo practicaste?')
    expect(stepNumbers(wrapper)).toEqual(['01', '02', '03', '04'])
    expect(wrapper.text()).toContain('Problema 1')
    expect(search).toHaveBeenCalledWith(expect.objectContaining({ pattern: '' }))
  })
})
