import { describe, expect, it } from 'vitest'

import { segment } from '@/shared/utils/path'

describe('segment', () => {
  it('keeps ordinary ids and slugs unchanged', () => {
    expect(segment(42)).toBe('42')
    expect(segment('two-pointers')).toBe('two-pointers')
  })

  it('encodes slashes and query characters so a param cannot add path segments', () => {
    expect(segment('../../user/reports/1?x=')).toBe('..%2F..%2Fuser%2Freports%2F1%3Fx%3D')
  })
})
