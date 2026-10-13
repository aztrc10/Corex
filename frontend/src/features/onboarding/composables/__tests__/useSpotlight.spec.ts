import { describe, expect, it } from 'vitest'

import {
  PAD,
  TEXT_PAD,
  paddingFor,
  scrollBlockFor,
} from '@/features/onboarding/composables/useSpotlight'

describe('paddingFor', () => {
  const bare = { backgroundColor: 'rgba(0, 0, 0, 0)', borderTopWidth: '0px', boxShadow: 'none' }

  it('gives bare text, like a page title, twice the room so the hole does not hug its letters', () => {
    expect(paddingFor(bare)).toBe(TEXT_PAD)
  })

  it('keeps the tight padding around anything with a surface of its own', () => {
    expect(paddingFor({ ...bare, backgroundColor: 'rgb(18, 19, 24)' })).toBe(PAD)
    expect(paddingFor({ ...bare, borderTopWidth: '1px' })).toBe(PAD)
    expect(paddingFor({ ...bare, boxShadow: '0 1px 2px rgba(0, 0, 0, 0.2)' })).toBe(PAD)
  })
})

describe('scrollBlockFor', () => {
  it('centres a target that fits comfortably on screen', () => {
    expect(scrollBlockFor(240, 844)).toBe('center')
  })

  // The pattern detail's problem list: centred, it showed rows from its middle and no title.
  it('shows a target taller than half the screen from its top', () => {
    expect(scrollBlockFor(1600, 844)).toBe('start')
  })
})
