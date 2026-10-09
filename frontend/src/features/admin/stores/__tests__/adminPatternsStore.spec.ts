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

import * as patternService from '@/features/admin/services/adminPatternService'
import { useAdminPatternsStore } from '@/features/admin/stores/adminPatternsStore'
import type { Pattern } from '@/features/admin/types/admin'
import type { PaginationMeta } from 'types/api'

type AnyMock = Mock<AnyMockFn>

const list = patternService.list as unknown as AnyMock
const create = patternService.create as unknown as AnyMock
const update = patternService.update as unknown as AnyMock
const remove = patternService.remove as unknown as AnyMock

const pattern: Pattern = {
  id: 5,
  pattern_name: 'Binary Search',
  slug: 'binary-search',
  tier: 1,
  track: 'both',
  description: null,
  sort_order: 4,
  problems_per_pattern: 2,
  created_at: '2026-09-05T00:00:00.000000Z',
  updated_at: '2026-09-05T00:00:00.000000Z',
}

const meta: PaginationMeta = {
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 1,
  from: 1,
  to: 1,
}

const page = (items = [pattern], pageMeta = meta) => ({ data: { data: items, meta: pageMeta } })

function apiError(status: number, data: Record<string, unknown>) {
  return { response: { status, data } }
}

describe('adminPatternsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('loads the paginated list and exposes its meta', async () => {
    list.mockResolvedValue(page())
    const store = useAdminPatternsStore()

    await store.load()

    expect(store.status).toBe('ok')
    expect(store.items).toHaveLength(1)
    expect(store.meta?.total).toBe(1)
    expect(store.isEmpty).toBe(false)
    expect(store.error).toBe('')
  })

  it('reports an empty catalogue once the list resolves with no items', async () => {
    list.mockResolvedValue(page([], { ...meta, total: 0, from: null, to: null }))
    const store = useAdminPatternsStore()

    await store.load()

    expect(store.isEmpty).toBe(true)
  })

  it('keeps the failing status code so the view can title the error', async () => {
    list.mockRejectedValue(
      apiError(403, { detail: 'No tienes permisos para acceder a este recurso.' }),
    )
    const store = useAdminPatternsStore()

    await store.load()

    expect(store.status).toBe('error')
    expect(store.errorStatus).toBe(403)
    expect(store.error).toBe('No tienes permisos para acceder a este recurso.')
  })

  it('sends only the active filters and reloads on save', async () => {
    list.mockResolvedValue(page())
    create.mockResolvedValue({ data: { data: pattern } })
    const store = useAdminPatternsStore()

    const saved = await store.save({ pattern_name: 'Two Pointers', tier: 1 })

    expect(saved).toBeTruthy()
    expect(create).toHaveBeenCalledWith({ pattern_name: 'Two Pointers', tier: 1 })
    expect(list).toHaveBeenCalledWith({ pattern_name: undefined, tier: undefined, page: 1 })
  })

  it('routes a 422 to fieldErrors and leaves the general banner empty', async () => {
    create.mockRejectedValue(
      apiError(422, {
        detail: 'Los datos proporcionados no son válidos.',
        errors: { pattern_name: ['Ya existe un patrón con ese nombre.'] },
      }),
    )
    const store = useAdminPatternsStore()

    const saved = await store.save({ pattern_name: 'Binary Search', tier: 1 })

    expect(saved).toBe(false)
    expect(store.fieldErrors.pattern_name?.[0]).toBe('Ya existe un patrón con ese nombre.')
    expect(store.error).toBe('')
    expect(store.saving).toBe(false)
  })

  it('routes a non-422 failure to the general banner and leaves fields clean', async () => {
    update.mockRejectedValue(apiError(500, { detail: 'Error interno del servidor.' }))
    const store = useAdminPatternsStore()

    const saved = await store.save({ tier: 2 }, 'binary-search')

    expect(saved).toBe(false)
    expect(store.error).toBe('Error interno del servidor.')
    expect(store.fieldErrors).toEqual({})
  })

  it('goes back to the first page whenever a filter changes', async () => {
    list.mockResolvedValue(page())
    const store = useAdminPatternsStore()
    store.filters = { pattern_name: '', tier: '', page: 3 }

    await store.setFilters({ pattern_name: 'bin' })

    expect(store.filters.page).toBe(1)
    expect(list).toHaveBeenCalledWith({ pattern_name: 'bin', tier: undefined, page: 1 })
  })

  it('steps back a page when the last row of a tail page is deleted', async () => {
    list.mockResolvedValue(page())
    remove.mockResolvedValue({ data: {} })
    const store = useAdminPatternsStore()
    store.items = [pattern]
    store.filters = { pattern_name: '', tier: '', page: 2 }

    await store.remove('binary-search')

    expect(remove).toHaveBeenCalledWith('binary-search')
    expect(store.filters.page).toBe(1)
  })
})
