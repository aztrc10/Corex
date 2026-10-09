import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'

describe('DifficultyBadge', () => {
  it('carries the judge rating next to the difficulty, named for screen readers', () => {
    const badge = mount(DifficultyBadge, { props: { difficulty: 'hard', rating: 2700 } })

    expect(badge.text()).toBe('Difícil rating 2700')
    expect(badge.get('.sr-only').text()).toBe('rating')
  })

  it('shows the difficulty alone when the judge has no rating', () => {
    const badge = mount(DifficultyBadge, { props: { difficulty: 'easy', rating: null } })

    expect(badge.text()).toBe('Fácil')
  })
})
