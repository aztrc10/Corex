import { describe, expect, it } from 'vitest'

import { toApiUrl, toDisplayUrl } from '@/features/admin/utils/url'

describe('toDisplayUrl (stored value -> form field)', () => {
  it('strips the default https scheme rendered as a literal affix', () => {
    expect(toDisplayUrl('https://leetcode.com/problems/two-sum')).toBe(
      'leetcode.com/problems/two-sum',
    )
  })

  it('keeps an explicit http scheme visible', () => {
    expect(toDisplayUrl('http://example.test/a')).toBe('http://example.test/a')
  })

  it('renders an absent url as an empty field', () => {
    expect(toDisplayUrl(null)).toBe('')
    expect(toDisplayUrl(undefined)).toBe('')
  })
})

describe('toApiUrl (form field -> payload)', () => {
  it('prepends https when the user typed no scheme', () => {
    expect(toApiUrl('leetcode.com/problems/two-sum')).toBe('https://leetcode.com/problems/two-sum')
  })

  it('leaves an explicit scheme untouched', () => {
    expect(toApiUrl('http://example.test/a')).toBe('http://example.test/a')
    expect(toApiUrl('https://example.test/a')).toBe('https://example.test/a')
  })

  it('sends null for an empty or blank field', () => {
    expect(toApiUrl('')).toBeNull()
    expect(toApiUrl('   ')).toBeNull()
  })

  it('round-trips a stored https url unchanged', () => {
    const stored = 'https://leetcode.com/problems/valid-parentheses/'
    expect(toApiUrl(toDisplayUrl(stored))).toBe(stored)
  })
})
