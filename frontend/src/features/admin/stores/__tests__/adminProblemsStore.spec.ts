import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/features/admin/services/adminPatternService', () => ({
  list: vi.fn<AnyMockFn>(),
  show: vi.fn<AnyMockFn>(),
  create: vi.fn<AnyMockFn>(),
  update: vi.fn<AnyMockFn>(),
  remove: vi.fn<AnyMockFn>(),
}))
vi.mock('@/features/admin/services/adminProblemService', () => ({
  list: vi.fn<AnyMockFn>(),
  create: vi.fn<AnyMockFn>(),
  update: vi.fn<AnyMockFn>(),
  remove: vi.fn<AnyMockFn>(),
}))

import * as patternService from '@/features/admin/services/adminPatternService'
import * as problemService from '@/features/admin/services/adminProblemService'
import { useAdminProblemsStore } from '@/features/admin/stores/adminProblemsStore'
import type { Pattern, Problem } from '@/features/admin/types/admin'
import type { PaginationMeta } from 'types/api'

type AnyMock = Mock<AnyMockFn>

const showPattern = patternService.show as unknown as AnyMock
const listProblems = problemService.list as unknown as AnyMock
const createProblem = problemService.create as unknown as AnyMock

const pattern: Pattern = {
  id: 1,
  pattern_name: 'HashMap / HashSet',
  slug: 'hashmap-hashset',
  tier: 1,
  track: 'both',
  description: null,
  sort_order: 1,
  problems_per_pattern: 1,
  created_at: '2026-09-05T00:00:00.000000Z',
  updated_at: '2026-09-05T00:00:00.000000Z',
}

const problem: Problem = {
  id: 9,
  problem_name: 'Two Sum',
  slug: 'two-sum',
  url: 'https://leetcode.com/problems/two-sum',
  description: null,
  difficulty: 'easy',
}

const meta: PaginationMeta = {
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 1,
  from: 1,
  to: 1,
}

function apiError(status: number, data: Record<string, unknown>) {
  return { response: { status, data } }
}

describe('adminProblemsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('resolves the pattern first, then its problems', async () => {
    showPattern.mockResolvedValue({ data: { data: pattern } })
    listProblems.mockResolvedValue({ data: { data: [problem], meta } })
    const store = useAdminProblemsStore()

    await store.loadForPattern('hashmap-hashset')

    expect(showPattern).toHaveBeenCalledWith('hashmap-hashset')
    expect(store.patternName).toBe('HashMap / HashSet')
    expect(store.items).toHaveLength(1)
    expect(store.status).toBe('ok')
  })

  it('flags a missing pattern as notFound and never lists its problems', async () => {
    showPattern.mockRejectedValue(apiError(404, { detail: 'El patrón solicitado no existe.' }))
    const store = useAdminProblemsStore()

    await store.loadForPattern('does-not-exist')

    expect(store.notFound).toBe(true)
    expect(store.errorStatus).toBe(404)
    expect(store.status).toBe('error')
    expect(listProblems).not.toHaveBeenCalled()
  })

  it('surfaces a list failure without claiming the pattern is missing', async () => {
    showPattern.mockResolvedValue({ data: { data: pattern } })
    listProblems.mockRejectedValue(apiError(500, { detail: 'Error interno del servidor.' }))
    const store = useAdminProblemsStore()

    await store.loadForPattern('hashmap-hashset')

    expect(store.status).toBe('error')
    expect(store.notFound).toBe(false)
    expect(store.error).toBe('Error interno del servidor.')
  })

  it('creates against the pattern in context and refreshes only the list', async () => {
    showPattern.mockResolvedValue({ data: { data: pattern } })
    listProblems.mockResolvedValue({ data: { data: [problem], meta } })
    createProblem.mockResolvedValue({ data: { data: problem } })
    const store = useAdminProblemsStore()
    await store.loadForPattern('hashmap-hashset')
    showPattern.mockClear()

    const saved = await store.save({ problem_name: 'Valid Anagram', url: null })

    expect(saved).toBeTruthy()
    expect(createProblem).toHaveBeenCalledWith({
      problem_name: 'Valid Anagram',
      url: null,
      pattern_ids: [pattern.id],
    })
    expect(showPattern).not.toHaveBeenCalled()
  })

  it('routes a 422 to fieldErrors and leaves the general banner empty', async () => {
    createProblem.mockRejectedValue(
      apiError(422, {
        detail: 'Los datos proporcionados no son válidos.',
        errors: { url: ['La URL no es válida.'] },
      }),
    )
    const store = useAdminProblemsStore()

    const saved = await store.save({ problem_name: 'X', url: 'https://nope' })

    expect(saved).toBe(false)
    expect(store.fieldErrors.url?.[0]).toBe('La URL no es válida.')
    expect(store.error).toBe('')
  })

  it('goes back to the first page whenever the search changes', async () => {
    listProblems.mockResolvedValue({ data: { data: [problem], meta } })
    const store = useAdminProblemsStore()
    store.pattern = 'hashmap-hashset'
    store.scope = 'pattern'
    store.filters = { problem_name: '', difficulty: '', pattern: '', page: 4 }

    await store.setFilters({ problem_name: 'two' })

    expect(store.filters.page).toBe(1)
    expect(listProblems).toHaveBeenCalledWith({
      pattern: 'hashmap-hashset',
      problem_name: 'two',
      difficulty: undefined,
      page: 1,
    })
  })
})
