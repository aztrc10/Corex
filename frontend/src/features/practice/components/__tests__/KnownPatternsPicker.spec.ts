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
})
