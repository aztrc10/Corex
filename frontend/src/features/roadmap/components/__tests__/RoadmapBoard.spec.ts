import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import RoadmapBoard from '@/features/roadmap/components/RoadmapBoard.vue'
import { PANEL_RESERVE } from '@/features/roadmap/utils/board'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'
import type { PatternTier } from 'types/memory'

function node(id: number, tier: PatternTier, overrides: Partial<RoadmapNode> = {}): RoadmapNode {
  return {
    id,
    name: `Pattern ${id}`,
    slug: `pattern-${id}`,
    tier,
    track: 'both',
    sort_order: 0,
    description: '',
    problems_count: 0,
    state: null,
    ...overrides,
  }
}

const nodes = [node(1, 1), node(2, 1), node(3, 2)]

function mountBoard(overrides: Record<string, unknown> = {}) {
  return mount(RoadmapBoard, {
    props: {
      nodes,
      visible: nodes,
      selectedId: null,
      nearIds: new Set<number>(),
      blockedIds: new Set<number>(),
      prerequisiteIds: [],
      dependentIds: [],
      ...overrides,
    },
    global: { stubs: { RouterLink: true } },
  })
}

describe('RoadmapBoard', () => {
  it('gives every tier a column header with its counter and note', () => {
    const wrapper = mountBoard()

    expect(wrapper.text()).toContain('Tier 1')
    expect(wrapper.text()).toContain('Tier 2')
    expect(wrapper.text()).toContain('Fundamentos')
  })

  it('shows a filtered column as "shown/total" instead of silently shrinking', () => {
    const wrapper = mountBoard({ visible: [nodes[0]!] })

    expect(wrapper.text()).toContain('1/2')
  })

  it('places one pill per visible pattern', () => {
    const wrapper = mountBoard({ visible: [nodes[0]!, nodes[2]!] })

    expect(wrapper.findAll('button[aria-pressed]')).toHaveLength(2)
  })

  // The whole point of the redesign: a 40-pattern catalogue draws no mesh at rest.
  it('draws no connectors while nothing is selected', () => {
    const wrapper = mountBoard()

    expect(wrapper.findAll('path')).toHaveLength(0)
  })

  it('draws one connector and arrowhead per direct neighbour once a pattern is selected', () => {
    const wrapper = mountBoard({
      selectedId: 2,
      nearIds: new Set([1, 2, 3]),
      prerequisiteIds: [1],
      dependentIds: [3],
    })

    // Two edges, each a line plus its arrowhead.
    expect(wrapper.findAll('path')).toHaveLength(4)
  })

  // `stroke="var(--x)"` does not resolve as an SVG presentation attribute and falls back to
  // `none`, which once left the whole graph invisible.
  it('colors a connector with a CSS value that resolves, carried on style', () => {
    const wrapper = mountBoard({
      selectedId: 2,
      nearIds: new Set([1, 2]),
      prerequisiteIds: [1],
      dependentIds: [],
    })

    const line = wrapper.findAll('path')[0]!

    expect(line.attributes('style')).toContain('var(--color-primary)')
    expect(line.attributes('stroke')).toBeUndefined()
  })

  it('dims everything outside the selected pattern and its neighbours', () => {
    const wrapper = mountBoard({
      selectedId: 1,
      nearIds: new Set([1, 3]),
      prerequisiteIds: [],
      dependentIds: [3],
    })

    const pills = wrapper.findAll('button[aria-pressed]')

    expect(pills[0]!.classes()).toContain('opacity-100')
    expect(pills[1]!.classes()).toContain('opacity-30')
    expect(pills[2]!.classes()).toContain('opacity-100')
  })

  it('emits the picked pattern', async () => {
    const wrapper = mountBoard()

    await wrapper.findAll('button[aria-pressed]')[1]!.trigger('click')

    expect(wrapper.emitted('pick')).toEqual([[2]])
  })

  // The board grows by the window's footprint so there is somewhere to scroll the selection to.
  // The columns must not pay for it: if they re-flowed, every pill would jump on selection.
  it('grows by the window reserve when a pattern is selected, without moving a single column', () => {
    const at = (wrapper: ReturnType<typeof mountBoard>) =>
      wrapper.findAll('button[aria-pressed]').map((pill) => pill.attributes('style'))

    const idle = mountBoard()
    const open = mountBoard({ selectedId: 2, nearIds: new Set([2]) })

    const idleWidth = Number(
      /width: (\d+)px/.exec(idle.find('.relative').attributes('style') ?? '')?.[1],
    )
    const openWidth = Number(
      /width: (\d+)px/.exec(open.find('.relative').attributes('style') ?? '')?.[1],
    )

    expect(openWidth).toBe(idleWidth + PANEL_RESERVE)
    expect(at(open)).toEqual(at(idle))
  })

  it('offers a way out when the filter empties the board', async () => {
    const wrapper = mountBoard({ visible: [] })

    expect(wrapper.text()).toContain('Ningún patrón coincide con el filtro.')
    await wrapper.find('button').trigger('click')

    expect(wrapper.emitted('reset')).toHaveLength(1)
  })
})
