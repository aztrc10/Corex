import { describe, expect, it } from 'vitest'

import { inGoal, orderForPractice } from '@/shared/utils/practice'
import type { PracticeProfile } from 'types/practice'

describe('inGoal', () => {
  it('keeps the patterns of the goal and the shared ones', () => {
    expect(inGoal('interview', 'interview')).toBe(true)
    expect(inGoal('both', 'competitive')).toBe(true)
    expect(inGoal('competitive', 'interview')).toBe(false)
  })

  it('keeps every pattern without a goal or with a goal of both tracks', () => {
    expect(inGoal('competitive', null)).toBe(true)
    expect(inGoal('interview', 'both')).toBe(true)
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
