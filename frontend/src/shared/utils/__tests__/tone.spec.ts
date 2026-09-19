import { describe, expect, it } from 'vitest'

import { dueTone } from '@/shared/utils/tone'

describe('dueTone', () => {
  it('asks for action when overdue, attention when due today and is activity otherwise', () => {
    expect(dueTone(true, false)).toBe('danger')
    expect(dueTone(true, true)).toBe('danger')
    expect(dueTone(false, true)).toBe('warning')
    expect(dueTone(false, false)).toBe('telemetry')
  })
})
