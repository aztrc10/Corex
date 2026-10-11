import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import { changeNotice, confirmsChange, judgesHint } from '@/features/practice/utils/practice'
import type { PracticeProfile } from 'types/practice'

const KEPT = 'Tus repasos, tu memoria, tus métricas y los patrones que dominas se conservan.'

function profile(overrides: Partial<PracticeProfile> = {}): PracticeProfile {
  return {
    goal: 'interview',
    level: 'intermediate',
    platforms: ['leetcode'],
    ratings: {},
    known_pattern_ids: [],
    ...overrides,
  }
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(new Date('2026-10-08T15:00:00Z'))
})

afterEach(() => {
  vi.useRealTimers()
})

describe('confirmsChange', () => {
  it('confirms a goal change or a dropped upcoming interview, and nothing else', () => {
    const interviewing = profile({ interview_date: '2026-11-12' })

    expect(confirmsChange(profile(), { ...profile(), goal: 'general' })).toBe(true)
    expect(confirmsChange(interviewing, { ...interviewing, interview_date: null })).toBe(true)
    expect(confirmsChange(interviewing, { ...interviewing, level: 'advanced' })).toBe(false)
    expect(confirmsChange(null, profile())).toBe(false)
  })
})

describe('changeNotice', () => {
  it('says the competitive target and its progress go', () => {
    const competing = profile({ goal: 'competitive', target_tier: 4 })

    expect(changeNotice(competing, { ...competing, goal: 'general' })).toBe(
      `Se borrará tu meta (hasta Tier 4 · Avanzado) y dejarás de ver tu avance hacia ella en el resumen. ${KEPT}`,
    )
  })

  it('says the interview date goes and the reviews go back to their calendar', () => {
    const interviewing = profile({ interview_date: '2026-11-12' })

    expect(changeNotice(interviewing, { ...interviewing, goal: 'competitive', interview_date: null })).toBe(
      `Se borrará la fecha de tu entrevista (12 de noviembre) y tus repasos volverán a su calendario normal. ${KEPT}`,
    )
  })

  it('names the new goal when nothing is lost', () => {
    expect(changeNotice(profile({ goal: 'general' }), { ...profile(), goal: 'competitive' })).toBe(
      `Verás los patrones de Programación competitiva. ${KEPT}`,
    )
  })
})

describe('judgesHint', () => {
  it('points out a goal whose usual judges are all left out', () => {
    expect(judgesHint('competitive', ['leetcode'])).toContain('agrega Codeforces, AtCoder o CSES')
    expect(judgesHint('competitive', ['leetcode', 'cses'])).toBe('')
    expect(judgesHint('general', ['codeforces'])).toContain('LeetCode')
    expect(judgesHint(null, [])).toBe('')
  })
})
