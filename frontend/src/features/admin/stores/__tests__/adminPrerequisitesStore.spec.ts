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
vi.mock('@/features/admin/services/adminPrerequisiteService', () => ({
  list: vi.fn<AnyMockFn>(),
  create: vi.fn<AnyMockFn>(),
  update: vi.fn<AnyMockFn>(),
  remove: vi.fn<AnyMockFn>(),
}))

import * as patternService from '@/features/admin/services/adminPatternService'
import * as prerequisiteService from '@/features/admin/services/adminPrerequisiteService'
import { useAdminPrerequisitesStore } from '@/features/admin/stores/adminPrerequisitesStore'
import type { Pattern } from '@/features/admin/types/admin'

type AnyMock = Mock<AnyMockFn>

const showPattern = patternService.show as unknown as AnyMock
const listPrerequisites = prerequisiteService.list as unknown as AnyMock
const createPrerequisite = prerequisiteService.create as unknown as AnyMock
const updatePrerequisite = prerequisiteService.update as unknown as AnyMock

const pattern: Pattern = {
  id: 4,
  pattern_name: 'Sliding Window',
  slug: 'sliding-window',
  tier: 2,
  track: 'both',
  description: null,
  sort_order: 1,
  created_at: '2026-09-05T00:00:00.000000Z',
  updated_at: '2026-09-05T00:00:00.000000Z',
}

const hashmap: Pattern = {
  ...pattern,
  id: 1,
  pattern_name: 'HashMap / HashSet',
  slug: 'hashmap-hashset',
  tier: 1,
  track: 'both',
}

function apiError(status: number, data: Record<string, unknown>) {
  return { response: { status, data } }
}

describe('adminPrerequisitesStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('resolves the pattern, then lists its prerequisites', async () => {
    showPattern.mockResolvedValue({ data: { data: pattern } })
    listPrerequisites.mockResolvedValue({ data: { data: [hashmap] } })
    const store = useAdminPrerequisitesStore()

    await store.loadForPattern('sliding-window')

    expect(listPrerequisites).toHaveBeenCalledWith('sliding-window')
    expect(store.patternName).toBe('Sliding Window')
    expect(store.assignedIds).toEqual([1])
    expect(store.status).toBe('ok')
  })

  it('flags a missing pattern as notFound and never lists', async () => {
    showPattern.mockRejectedValue(apiError(404, { detail: 'El patrón solicitado no existe.' }))
    const store = useAdminPrerequisitesStore()

    await store.loadForPattern('does-not-exist')

    expect(store.notFound).toBe(true)
    expect(store.status).toBe('error')
    expect(listPrerequisites).not.toHaveBeenCalled()
  })

  it('adds a prerequisite and returns the backend message', async () => {
    createPrerequisite.mockResolvedValue({
      data: { message: 'Prerequisito agregado correctamente.' },
    })
    listPrerequisites.mockResolvedValue({ data: { data: [hashmap] } })
    const store = useAdminPrerequisitesStore()
    store.pattern = 'sliding-window'

    const result = await store.add(1)

    expect(createPrerequisite).toHaveBeenCalledWith('sliding-window', {
      prerequisite_pattern_id: 1,
    })
    expect(result).toBe('Prerequisito agregado correctamente.')
    expect(store.items).toHaveLength(1)
  })

  it('routes a cycle rejection to fieldErrors, not to the general banner', async () => {
    createPrerequisite.mockRejectedValue(
      apiError(422, {
        detail: 'Revisa los datos enviados e inténtalo de nuevo.',
        errors: { prerequisite_pattern_id: ['Eso crearía un ciclo de prerequisitos.'] },
      }),
    )
    const store = useAdminPrerequisitesStore()
    store.pattern = 'sliding-window'

    const result = await store.add(9)

    expect(result).toBe(false)
    expect(store.fieldErrors.prerequisite_pattern_id?.[0]).toBe(
      'Eso crearía un ciclo de prerequisitos.',
    )
    expect(store.error).toBe('')
  })

  it('replaces a prerequisite by pointing the edge at the new pattern', async () => {
    updatePrerequisite.mockResolvedValue({
      data: { message: 'Prerequisito actualizado correctamente.' },
    })
    listPrerequisites.mockResolvedValue({ data: { data: [] } })
    const store = useAdminPrerequisitesStore()
    store.pattern = 'sliding-window'

    const result = await store.replace('prefix-sum', 5)

    expect(updatePrerequisite).toHaveBeenCalledWith('sliding-window', 'prefix-sum', {
      prerequisite_pattern_id: 5,
    })
    expect(result).toBe('Prerequisito actualizado correctamente.')
  })
})
