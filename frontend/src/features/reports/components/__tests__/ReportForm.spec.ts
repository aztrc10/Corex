import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'

import type { User } from '@/features/auth/services/authService'
import { useAuthStore } from '@/features/auth/stores/authStore'
import * as problemService from '@/features/problems/services/problemService'
import { useProblemLookupStore } from '@/features/problems/stores/problemLookupStore'
import type { CatalogProblem, ProblemLookup } from '@/features/problems/types/problems'
import ReportForm from '@/features/reports/components/ReportForm.vue'
import { useReportFormStore } from '@/features/reports/stores/reportFormStore'
import { useReportsStore } from '@/features/reports/stores/reportsStore'
import type { ProblemOption } from '@/features/reports/types/reports'
import type { PatternSummary } from 'types/memory'

vi.mock('@/features/problems/services/problemService')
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

/** The catalog problem a link lookup answers with: the full catalog shape. */
function catalogProblem(id: number, patterns: PatternSummary[]): CatalogProblem {
  return { ...problem(id, patterns), platform: 'codeforces', description: null, rating: null }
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

function submitButton(wrapper: ReturnType<typeof mountForm>) {
  return wrapper.findAll('button').find((button) => button.text().includes('Registrar intento'))!
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  vi.mocked(problemService.list).mockResolvedValue({
    data: { data: [], meta: null },
  } as unknown as Awaited<ReturnType<typeof problemService.list>>)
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

  it('settles a problem picked from the list into its summary, so the list stops in the way', async () => {
    const form = useReportFormStore()
    form.problems = [problem(1, [unionFind])]
    form.problemsStatus = 'ok'
    const wrapper = mountForm({ lockedPattern: unionFind })

    await wrapper.get('button[aria-pressed]').trigger('click')

    expect(wrapper.text()).toContain('Problema elegido')
    expect(wrapper.find('button[aria-pressed]').exists()).toBe(false)
    expect(wrapper.findAll('button').map((button) => button.text())).toContain(
      'Elegir otro problema',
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

describe('ReportForm outside the catalog', () => {
  const codeforces: ProblemLookup = {
    platform: 'codeforces',
    external_id: '1850A',
    url: 'https://codeforces.com/problemset/problem/1850/A',
    suggested_name: 'Codeforces 1850A',
    problem: null,
  }

  function lookupAnswers(lookup: ProblemLookup) {
    vi.mocked(problemService.lookup).mockResolvedValue({
      data: { data: lookup },
    } as unknown as Awaited<ReturnType<typeof problemService.lookup>>)
  }

  async function goOutside(wrapper: ReturnType<typeof mountForm>) {
    const button = wrapper.findAll('button').find((b) => b.text() === 'No está en el catálogo')
    await button!.trigger('click')
  }

  async function pasteLink(wrapper: ReturnType<typeof mountForm>, url: string) {
    await wrapper.find('#report-problem-url').setValue(url)
    await vi.advanceTimersByTimeAsync(400)
    await flushPromises()
  }

  async function answer(wrapper: ReturnType<typeof mountForm>, patternId: number) {
    await wrapper.find('#report-outside-pattern').setValue(String(patternId))
    await wrapper.find('input[type="radio"][value="solved"]').setValue()
    await wrapper.find('form').trigger('submit')
    await flushPromises()
  }

  beforeEach(() => {
    vi.useFakeTimers()
    useReportsStore().patternOptions = [graphs, unionFind]
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('reports a judge problem by its rebuilt link alone, under any pattern', async () => {
    lookupAnswers(codeforces)
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm()

    await goOutside(wrapper)
    await pasteLink(wrapper, 'https://codeforces.com/contest/1850/problem/a')

    expect(problemService.lookup).toHaveBeenCalledWith(
      'https://codeforces.com/contest/1850/problem/a',
    )
    // The link's name is only offered: sent as a title, it would outvote the names people give.
    const title = wrapper.find('#report-problem-title')
    expect((title.element as HTMLInputElement).value).toBe('')
    expect(title.attributes('placeholder')).toBe('Codeforces 1850A')
    expect(wrapper.text()).toContain('si lo dejas vacío usamos «Codeforces 1850A»')

    await answer(wrapper, unionFind.id)

    expect(submit).toHaveBeenCalledWith(
      {
        problem_url: 'https://codeforces.com/problemset/problem/1850/A',
        pattern_id: unionFind.id,
        result: 'solved',
        review_duration: null,
      },
      expect.objectContaining({ id: unionFind.id }),
    )
  })

  it('asks the rating of a Codeforces problem outside the catalog and sends it', async () => {
    lookupAnswers(codeforces)
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm()

    await goOutside(wrapper)
    await pasteLink(wrapper, 'https://codeforces.com/problemset/problem/1850/A')
    await wrapper.find('#report-problem-rating').setValue('800')
    await answer(wrapper, unionFind.id)

    expect(wrapper.text()).toContain('Rating 800')
    expect(submit).toHaveBeenCalledWith(
      expect.objectContaining({ problem_rating: 800 }),
      expect.objectContaining({ id: unionFind.id }),
    )
  })

  it('does not ask a rating of a judge that has none', async () => {
    lookupAnswers({
      platform: 'leetcode',
      external_id: 'jump-game-vi',
      url: 'https://leetcode.com/problems/jump-game-vi/',
      suggested_name: 'Jump Game Vi',
      problem: null,
    })
    const wrapper = mountForm()

    await goOutside(wrapper)
    await pasteLink(wrapper, 'https://leetcode.com/problems/jump-game-vi/')

    expect(wrapper.find('#report-problem-rating').exists()).toBe(false)
  })

  it('holds the report while the rating is not a whole number from 0 to 4000', async () => {
    lookupAnswers(codeforces)
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm()

    await goOutside(wrapper)
    await pasteLink(wrapper, 'https://codeforces.com/problemset/problem/1850/A')
    await wrapper.find('#report-problem-rating').setValue('5000')
    await answer(wrapper, unionFind.id)

    expect(submit).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Escribe un número entero entre 0 y 4000.')
  })

  it('sends the name the user typed along with the link', async () => {
    lookupAnswers(codeforces)
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm()

    await goOutside(wrapper)
    await wrapper.find('#report-problem-title').setValue('To My Critics')
    await pasteLink(wrapper, 'https://codeforces.com/problemset/problem/1850/A')
    await answer(wrapper, unionFind.id)

    expect(submit).toHaveBeenCalledWith(
      expect.objectContaining({
        problem_url: 'https://codeforces.com/problemset/problem/1850/A',
        problem_title: 'To My Critics',
      }),
      expect.objectContaining({ id: unionFind.id }),
    )
  })

  it('reports a problem from any other site by its name alone', async () => {
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm()

    await goOutside(wrapper)
    await wrapper.find('#report-problem-title').setValue('  Ejercicio 3 del libro ')
    await answer(wrapper, graphs.id)

    expect(problemService.lookup).not.toHaveBeenCalled()
    expect(submit).toHaveBeenCalledWith(
      {
        problem_title: 'Ejercicio 3 del libro',
        pattern_id: graphs.id,
        result: 'solved',
        review_duration: null,
      },
      expect.objectContaining({ id: graphs.id }),
    )
  })

  it('offers the catalog problem when the link is already in the catalog', async () => {
    lookupAnswers({ ...codeforces, problem: catalogProblem(5, [unionFind]) })
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm()

    await goOutside(wrapper)
    await pasteLink(wrapper, 'https://codeforces.com/problemset/problem/1850/A')
    const useIt = wrapper.findAll('button').find((b) => b.text() === 'Usar el del catálogo')
    await useIt!.trigger('click')

    expect(wrapper.text()).toContain('Problema elegido')
    expect(wrapper.text()).toContain('Problema 5')

    await wrapper.find('input[type="radio"][value="solved"]').setValue()
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(submit).toHaveBeenCalledWith(
      expect.objectContaining({ problem_id: 5, pattern_id: unionFind.id }),
      expect.objectContaining({ id: unionFind.id }),
    )
  })

  it('opens outside the catalog with a preset link already looked up', async () => {
    lookupAnswers(codeforces)
    const wrapper = mountForm({ presetUrl: 'https://codeforces.com/problemset/problem/1850/A' })
    await vi.advanceTimersByTimeAsync(400)
    await flushPromises()

    expect(wrapper.text()).toContain('Problema fuera del catálogo')
    expect((wrapper.find('#report-problem-url').element as HTMLInputElement).value).toBe(
      'https://codeforces.com/problemset/problem/1850/A',
    )
    expect(problemService.lookup).toHaveBeenCalledWith(
      'https://codeforces.com/problemset/problem/1850/A',
    )
    expect(wrapper.find('#report-problem-title').attributes('placeholder')).toBe(
      'Codeforces 1850A',
    )
  })

  it('will not send a link it could not recognize', async () => {
    vi.mocked(problemService.lookup).mockRejectedValue({
      response: {
        status: 422,
        data: {
          detail: 'Revisa los datos enviados e inténtalo de nuevo.',
          errors: {
            url: ['Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.'],
          },
        },
      },
    })
    const wrapper = mountForm()

    await goOutside(wrapper)
    await wrapper.find('#report-problem-title').setValue('Two Sum')
    await pasteLink(wrapper, 'https://www.hackerrank.com/challenges/two-sum')
    await wrapper.find('#report-outside-pattern').setValue(String(graphs.id))
    await wrapper.find('input[type="radio"][value="solved"]').setValue()

    expect(wrapper.text()).toContain(
      'Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.',
    )
    expect(submitButton(wrapper).attributes('disabled')).toBeDefined()
  })

  it('never sends the previous link while the new one is being looked up', async () => {
    const atcoder: ProblemLookup = {
      platform: 'atcoder',
      external_id: 'abc300_a',
      url: 'https://atcoder.jp/contests/abc300/tasks/abc300_a',
      suggested_name: 'AtCoder abc300_a',
      problem: null,
    }
    vi.mocked(problemService.lookup)
      .mockResolvedValueOnce({ data: { data: codeforces } } as unknown as Awaited<
        ReturnType<typeof problemService.lookup>
      >)
      .mockResolvedValueOnce({ data: { data: atcoder } } as unknown as Awaited<
        ReturnType<typeof problemService.lookup>
      >)
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm()

    await goOutside(wrapper)
    await pasteLink(wrapper, codeforces.url)
    await wrapper.find('#report-outside-pattern').setValue(String(unionFind.id))
    await wrapper.find('input[type="radio"][value="solved"]').setValue()
    expect(submitButton(wrapper).attributes('disabled')).toBeUndefined()

    // Still waiting on the new link: the answer for the old one no longer counts for anything.
    await wrapper.find('#report-problem-url').setValue(atcoder.url)
    expect(wrapper.text()).not.toContain('1850A')
    expect(submitButton(wrapper).attributes('disabled')).toBeDefined()
    await wrapper.find('form').trigger('submit')
    expect(submit).not.toHaveBeenCalled()

    await vi.advanceTimersByTimeAsync(400)
    await flushPromises()
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(submit).toHaveBeenCalledWith(
      expect.objectContaining({ problem_url: atcoder.url }),
      expect.objectContaining({ id: unionFind.id }),
    )
  })

  // "Registrar otro" and leaving the page both unmount the form; the answer lives in the store.
  it('forgets the answer when the form goes away, so the next one starts clean', async () => {
    lookupAnswers(codeforces)
    const first = mountForm()
    await goOutside(first)
    await pasteLink(first, codeforces.url)
    first.unmount()

    expect(useProblemLookupStore().result).toBeNull()

    const next = mountForm()
    await goOutside(next)

    expect(next.text()).not.toContain('1850A')
    expect(next.text()).toContain('Sin problema elegido')
  })

  // The catalog's link box shares the store, so an answer may be waiting there.
  it('shows no answer left over from before when going outside the catalog', async () => {
    const lookup = useProblemLookupStore()
    lookup.result = codeforces
    lookup.status = 'ok'
    const wrapper = mountForm()

    await goOutside(wrapper)

    expect(lookup.result).toBeNull()
    expect(wrapper.text()).not.toContain('1850A')
  })

  // A live region created together with its text is often not read.
  it('announces the lookup answer through a live region that stays mounted', async () => {
    lookupAnswers(codeforces)
    const wrapper = mountForm()
    await goOutside(wrapper)
    const region = wrapper.find('[aria-live="polite"]').element

    await pasteLink(wrapper, codeforces.url)

    expect(wrapper.find('[aria-live="polite"]').element).toBe(region)
    expect(region.textContent).toContain('Codeforces 1850A')
  })

  // The link is in the catalog under another pattern: keeping the settled one on screen would
  // record the attempt under a pattern the user never sees.
  it('lets a settled pattern go when the catalog problem is not under it', async () => {
    lookupAnswers({ ...codeforces, problem: catalogProblem(5, [graphs]) })
    const submit = vi.spyOn(useReportFormStore(), 'submit').mockResolvedValue(true)
    const wrapper = mountForm({ lockedPattern: unionFind })

    await goOutside(wrapper)
    await pasteLink(wrapper, codeforces.url)
    const useIt = wrapper.findAll('button').find((b) => b.text() === 'Usar el del catálogo')
    await useIt!.trigger('click')

    expect(wrapper.text()).toContain('¿Bajo qué patrón lo practicaste?')
    expect(wrapper.text()).not.toContain('Union-Find')
    expect(stepNumbers(wrapper)).toEqual(['01', '02', '03', '04'])

    await wrapper.find('input[type="radio"][value="solved"]').setValue()
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(submit).toHaveBeenCalledWith(
      expect.objectContaining({ problem_id: 5, pattern_id: graphs.id }),
      expect.objectContaining({ id: graphs.id }),
    )
  })

  it('asks for the pattern when the catalog problem has several, none of them settled', async () => {
    const twoPointers: PatternSummary = {
      id: 11,
      pattern_name: 'Two Pointers',
      slug: 'two-pointers',
      tier: 1,
    }
    lookupAnswers({ ...codeforces, problem: catalogProblem(5, [graphs, twoPointers]) })
    const wrapper = mountForm({ lockedPattern: unionFind })

    await goOutside(wrapper)
    await pasteLink(wrapper, codeforces.url)
    const useIt = wrapper.findAll('button').find((b) => b.text() === 'Usar el del catálogo')
    await useIt!.trigger('click')
    await wrapper.find('input[type="radio"][value="solved"]').setValue()

    expect(wrapper.text()).toContain('¿Bajo qué patrón lo practicaste?')
    expect(submitButton(wrapper).attributes('disabled')).toBeDefined()

    await wrapper.find(`input[type="radio"][value="${twoPointers.id}"]`).setValue()

    expect(submitButton(wrapper).attributes('disabled')).toBeUndefined()
  })
})

describe('ReportForm as a step of the guided review', () => {
  function mountReview() {
    return mountForm({
      mode: 'review',
      lockedPattern: unionFind,
      suggestedProblem: { ...problem(1, [unionFind]), platform: 'leetcode' },
    })
  }

  it('keeps the pattern fixed and leaves out the summary that repeats the card above', () => {
    const wrapper = mountReview()
    const buttons = wrapper.findAll('button').map((button) => button.text())

    expect(buttons).not.toContain('Cambiar')
    expect(wrapper.text()).not.toContain('Tu intento')
    expect(stepNumbers(wrapper)).toEqual(['01', '02', '03'])
  })

  it('makes the problem the task, with its link to open it', () => {
    const wrapper = mountReview()
    const link = wrapper.get('a[target="_blank"]')

    expect(wrapper.text()).toContain('Resuelve este problema')
    expect(link.text()).toContain('Abrir en LeetCode')
    expect(link.attributes('href')).toBe('https://example.test/1')
  })

  it('offers to skip the pattern instead of cancelling the form', async () => {
    const wrapper = mountReview()
    const skip = wrapper.findAll('button').find((button) => button.text() === 'Saltar patrón')!

    await skip.trigger('click')

    expect(wrapper.emitted('skip')).toHaveLength(1)
    expect(wrapper.findAll('button').map((button) => button.text())).not.toContain('Cancelar')
  })
})

describe('ReportForm drafts', () => {
  const opened = {
    draftContext: 'union-find||',
    lockedPattern: unionFind,
    suggestedProblem: problem(1, [unionFind]),
  }

  function solvedRadio(wrapper: ReturnType<typeof mountForm>) {
    return wrapper.find<HTMLInputElement>('input[type="radio"][value="solved"]')
  }

  function buttonNamed(wrapper: ReturnType<typeof mountForm>, name: string) {
    return wrapper.findAll('button').find((button) => button.text() === name)!
  }

  /** Fills in the result and leaves the page, as a stray tap on the navigation would. */
  async function leaveHalfDone() {
    const first = mountForm(opened)
    await solvedRadio(first).setValue()
    first.unmount()
  }

  beforeEach(() => {
    sessionStorage.clear()
    useAuthStore().user = { id: 1 } as User
  })

  it('brings back what the user filled in after leaving and returning', async () => {
    await leaveHalfDone()
    const back = mountForm(opened)

    expect(back.text()).toContain('Recuperamos el intento que dejaste a medias.')
    expect(solvedRadio(back).element.checked).toBe(true)
  })

  it('starts over from the presets on "Descartar"', async () => {
    await leaveHalfDone()
    const back = mountForm(opened)

    await buttonNamed(back, 'Descartar').trigger('click')

    expect(back.text()).not.toContain('Recuperamos el intento')
    expect(solvedRadio(back).element.checked).toBe(false)
    expect(back.text()).toContain('Problema 1')
    expect(mountForm(opened).text()).not.toContain('Recuperamos el intento')
  })

  it('keeps nothing once the form is cancelled', async () => {
    const first = mountForm(opened)
    await solvedRadio(first).setValue()
    await buttonNamed(first, 'Cancelar').trigger('click')
    first.unmount()

    expect(mountForm(opened).text()).not.toContain('Recuperamos el intento')
  })

  it('keeps no draft of a form holding only what the page opened it with', () => {
    mountForm(opened).unmount()

    expect(mountForm(opened).text()).not.toContain('Recuperamos el intento')
  })
})
