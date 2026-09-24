import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import RoadmapEdges, { type StyledEdge } from '@/features/roadmap/components/RoadmapEdges.vue'

const edge: StyledEdge = {
  d: 'M0,0 L10,10',
  arrow: 'M0,0 L5,0 L2.5,5 Z',
  stroke: 'var(--color-success)',
  width: 1.3,
  opacity: 0.5,
}

describe('RoadmapEdges', () => {
  it('draws a connector path and an arrowhead per edge', () => {
    const wrapper = mount(RoadmapEdges, { props: { edges: [edge], width: 100, height: 100 } })

    const paths = wrapper.findAll('path')
    expect(paths).toHaveLength(2)
    expect(paths[0]!.attributes('d')).toBe(edge.d)
    expect(paths[1]!.attributes('d')).toBe(edge.arrow)
  })

  // `stroke="var(--x)"` as a presentation attribute does not resolve in browsers and falls back
  // to `none`, which silently hides every connector. The color must ride on `style`.
  it('carries the color on style, never on a presentation attribute', () => {
    const wrapper = mount(RoadmapEdges, { props: { edges: [edge], width: 100, height: 100 } })

    const [line, arrow] = wrapper.findAll('path')

    expect(line!.attributes('style')).toContain('var(--color-success)')
    expect(line!.attributes('stroke')).toBeUndefined()
    expect(arrow!.attributes('style')).toContain('var(--color-success)')
    expect(arrow!.attributes('fill')).toBeUndefined()
  })

  it('keeps the line visible by giving it a width and no fill', () => {
    const wrapper = mount(RoadmapEdges, { props: { edges: [edge], width: 100, height: 100 } })

    const style = wrapper.findAll('path')[0]!.attributes('style') ?? ''
    expect(style).toContain('stroke-width: 1.3px')
    expect(style).toContain('fill: none')
  })

  it('renders nothing but the canvas when there are no edges', () => {
    const wrapper = mount(RoadmapEdges, { props: { edges: [], width: 100, height: 100 } })

    expect(wrapper.findAll('path')).toHaveLength(0)
    expect(wrapper.find('svg').exists()).toBe(true)
  })
})
