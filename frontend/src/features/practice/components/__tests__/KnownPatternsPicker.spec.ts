import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import KnownPatternsPicker from '@/features/practice/components/KnownPatternsPicker.vue'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'
import type { PatternTier } from 'types/memory'

function node(id: number, tier: PatternTier): RoadmapNode {
  return {
    id,
    name: `Pattern ${id}`,
    slug: `pattern-${id}`,
    tier,
    track: 'both',
    sort_order: id,
    description: '',
    problems_count: 6,
    state: null,
  }
}

const nodes = [node(1, 1), node(2, 1), node(3, 2)]

describe('KnownPatternsPicker', () => {
  it('marks a pattern the user ticks', async () => {
    const wrapper = mount(KnownPatternsPicker, { props: { nodes, modelValue: [] } })

    await wrapper.findAll('input[type="checkbox"]')[2]!.setValue(true)

    expect(wrapper.emitted('update:modelValue')?.[0]?.[0]).toEqual([3])
  })

  it('marks a whole tier at once, and clears it once it is complete', async () => {
    const wrapper = mount(KnownPatternsPicker, { props: { nodes, modelValue: [2] } })

    await wrapper.get('button[aria-label^="Marcar todos los patrones de Tier 1"]').trigger('click')
    await wrapper.setProps({ modelValue: [2, 1] })
    await wrapper.get('button[aria-label^="Quitar todos los patrones de Tier 1"]').trigger('click')

    expect(wrapper.emitted('update:modelValue')).toEqual([[[2, 1]], [[]]])
  })

  it('folds every tier but the first, and opens one on request', async () => {
    // Visibility is only measured on a mounted document.
    const wrapper = mount(KnownPatternsPicker, {
      props: { nodes, modelValue: [] },
      attachTo: document.body,
    })
    const tierTwo = wrapper.get('button[aria-controls="tier-2"]')

    expect(wrapper.get('button[aria-controls="tier-1"]').attributes('aria-expanded')).toBe('true')
    expect(tierTwo.attributes('aria-expanded')).toBe('false')
    expect(wrapper.get('#tier-2').isVisible()).toBe(false)

    await tierTwo.trigger('click')

    expect(tierTwo.attributes('aria-expanded')).toBe('true')
    expect(wrapper.get('#tier-2').isVisible()).toBe(true)
    // Opening one leaves the others as they were.
    expect(wrapper.get('#tier-1').isVisible()).toBe(true)
    wrapper.unmount()
  })
})
