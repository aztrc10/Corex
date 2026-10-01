import { describe, expect, it, vi } from 'vitest'

import { apiClient } from '@/shared/services/apiClient'
import * as prerequisiteService from '@/features/admin/services/adminPrerequisiteService'

type AnyMockFn = (...args: never[]) => unknown

vi.mock('@/shared/services/apiClient', () => ({
  apiClient: { post: vi.fn<AnyMockFn>(), delete: vi.fn<AnyMockFn>() },
}))

describe('adminPrerequisiteService', () => {
  it('keeps a traversal-shaped route param inside the prerequisites path', async () => {
    await prerequisiteService.create('../../user/reports/1', { prerequisite_pattern_id: 1 })

    const [url] = vi.mocked(apiClient.post).mock.calls[0] as [string]
    expect(new URL(`/api${url}`, 'http://localhost/').pathname).toMatch(
      /^\/api\/admin\/patterns\/[^/]+\/prerequisites$/,
    )
  })
})
