import { describe, expect, it } from 'vitest'

import { goalTrack, inGoal, orderForPractice } from '@/shared/utils/practice'
import type { PracticeProfile } from 'types/practice'

describe('goalTrack', () => {
  it('practises the interview track to improve one\'s logic', () => {
    expect(goalTrack('interview')).toBe('interview')
    expect(goalTrack('general')).toBe('interview')
    expect(goalTrack('competitive')).toBe('competitive')
  })
})

describe('inGoal', () => {
  const pattern = (track: 'interview' | 'competitive' | 'both', tier = 1) => ({ track, tier })

  it('keeps the patterns of the goal and the shared ones', () => {
    expect(inGoal(pattern('interview'), { goal: 'interview' })).toBe(true)
    expect(inGoal(pattern('both'), { goal: 'competitive' })).toBe(true)
    expect(inGoal(pattern('competitive'), { goal: 'interview' })).toBe(false)
  })

  it('shows the interview catalogue to improve one\'s logic', () => {
    expect(inGoal(pattern('interview'), { goal: 'general' })).toBe(true)
    expect(inGoal(pattern('both'), { goal: 'general' })).toBe(true)
    expect(inGoal(pattern('competitive'), { goal: 'general' })).toBe(false)
  })

  it('keeps every pattern without a profile', () => {
    expect(inGoal(pattern('competitive'), null)).toBe(true)
  })

  it('stops a competitive goal at its target tier', () => {
    const competitor = { goal: 'competitive' as const, target_tier: 3 }

    expect(inGoal(pattern('both', 3), competitor)).toBe(true)
    expect(inGoal(pattern('competitive', 4), competitor)).toBe(false)
    expect(inGoal(pattern('competitive', 5), { goal: 'competitive', target_tier: null })).toBe(true)
  })
})

describe('orderForPractice', () => {
  const problem = (
    problem_name: string,
    platform: 'leetcode' | 'codeforces',
    difficulty: 'easy' | 'medium' | 'hard',
    rating: number | null = null,
  ) => ({ problem_name, platform, difficulty, rating })

  const problems = [
    problem('Holes', 'codeforces', 'hard', 2700),
    problem('Two Sum', 'leetcode', 'easy'),
    problem('Books', 'codeforces', 'medium', 1400),
    problem('Registration System', 'codeforces', 'medium', 1300),
  ]

  const competitor: PracticeProfile = {
    goal: 'competitive',
    level: 'advanced',
    platforms: ['codeforces'],
    ratings: {},
    known_pattern_ids: [],
  }

  it('puts the judges of the user first, then climbs from easy to hard and by rating', () => {
    expect(orderForPractice(problems, competitor).map((item) => item.problem_name)).toEqual([
      'Registration System',
      'Books',
      'Holes',
      'Two Sum',
    ])
  })

  it('is the plain ladder without a profile', () => {
    expect(orderForPractice(problems, null).map((item) => item.problem_name)).toEqual([
      'Two Sum',
      'Registration System',
      'Books',
      'Holes',
    ])
  })
})
