import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'

import RoadmapPage from '@/features/roadmap/pages/RoadmapPage.vue'
import * as roadmapService from '@/features/roadmap/services/roadmapService'
import type { Roadmap, RoadmapNode } from '@/features/roadmap/types/roadmap'
import type { PatternTier } from 'types/memory'

vi.mock('@/features/roadmap/services/roadmapService')

function node(id: number, tier: PatternTier, name: string, practiced = false): RoadmapNode {
  return {
    id,
    name,
    slug: `pattern-${id}`,
    tier,
    track: 'both',
    sort_order: 0,
    description: '',
    problems_count: 0,
    state: practiced
      ? { strength: 'solid', retention: 0.9, next_review_due: null, is_overdue: false }
      : null,
  }
}

const roadmap: Roadmap = {
  nodes: [
    node(1, 1, 'HashMap / HashSet', true),
    node(2, 1, 'Two Pointers'),
    node(3, 2, 'Merge Intervals', true),
  ],
  edges: [{ pattern_id: 2, prerequisite_pattern_id: 1 }],
}

/** Drives `useMediaQuery`: jsdom has no matchMedia, so both branches need one supplied. */
function stubViewport(wide: boolean, tall = true) {
  vi.stubGlobal(
    'matchMedia',
    vi.fn((query: string) => ({
      matches: query.includes('min-width') && wide && (!query.includes('min-height') || tall),
      media: query,
      addEventListener: vi.fn<() => void>(),
      removeEventListener: vi.fn<() => void>(),
    })),
  )
}

async function mountPage(wide: boolean, tall = true) {
  stubViewport(wide, tall)
  vi.mocked(roadmapService.get).mockResolvedValue({
    data: { data: roadmap },
  } as Awaited<ReturnType<typeof roadmapService.get>>)

  const wrapper = mount(RoadmapPage, {
    global: { stubs: { RouterLink: { template: '<a><slot /></a>' } } },
  })
  await flushPromises()

  return wrapper
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  // The board scrolls a selection into view; jsdom has no layout, so the call must not throw.
  Element.prototype.scrollTo = vi.fn<
    (options?: ScrollToOptions) => void
  >() as unknown as Element['scrollTo']
})

afterEach(() => vi.unstubAllGlobals())

/** Mounts while the API has not answered yet, so the page stays on its skeleton. */
async function mountLoading(wide: boolean) {
  stubViewport(wide)
  vi.mocked(roadmapService.get).mockReturnValue(new Promise(() => {}))

  const wrapper = mount(RoadmapPage)
  await flushPromises()

  return wrapper.get('[role="status"]')
}

describe('RoadmapPage', () => {
  it('draws the board shape while it loads: the filter chips, one column per tier, the legend', async () => {
    const skeleton = await mountLoading(true)

    expect(skeleton.findAll('.rounded-full.border.px-3').length).toBe(6)
    expect(skeleton.findAll('.grid > div').length).toBe(5)
    expect(skeleton.text()).toContain('Sin practicar')
  })

  it('draws the phone list shape while it loads: tier tabs and pattern rows', async () => {
    const skeleton = await mountLoading(false)

    expect(skeleton.findAll('.min-w-21').length).toBe(5)
    expect(skeleton.findAll('.min-h-17').length).toBe(8)
    expect(skeleton.find('.grid').exists()).toBe(false)
  })

  it('summarises the catalogue in the subtitle', async () => {
    const wrapper = await mountPage(true)

    expect(wrapper.text()).toContain('3 patrones en 2 tiers · 2 en práctica')
  })

  it('renders the board with a column per tier above the breakpoint', async () => {
    const wrapper = await mountPage(true)

    expect(wrapper.text()).toContain('Tier 1')
    expect(wrapper.text()).toContain('Tier 2')
    expect(wrapper.text()).toContain('HashMap / HashSet')
    // Six chips on the board, each carrying its own count.
    expect(wrapper.findAll('[aria-pressed]').length).toBeGreaterThanOrEqual(6)
  })

  it('opens the floating detail on the board and closes it again', async () => {
    const wrapper = await mountPage(true)

    await wrapper.find('button[aria-label^="Two Pointers"]').trigger('click')
    expect(wrapper.find('aside[aria-label="Detalle del patrón"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Necesita (1)')

    await wrapper.find('button[aria-label="Cerrar detalle"]').trigger('click')
    expect(wrapper.find('aside[aria-label="Detalle del patrón"]').exists()).toBe(false)
  })

  it('replaces the board with one tier per screen below the breakpoint', async () => {
    const wrapper = await mountPage(false)

    expect(wrapper.find('[role="tablist"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('HashMap / HashSet')
    // Tier 2 lives behind its own tab, so its patterns are not on screen.
    expect(wrapper.text()).not.toContain('Merge Intervals')
    expect(wrapper.text()).toContain('Siguiente: Tier 2')
  })

  it('keeps the list on a phone turned sideways, too short for the board', async () => {
    const wrapper = await mountPage(true, false)

    expect(wrapper.find('[role="tablist"]').exists()).toBe(true)
    expect(wrapper.find('[data-tour="roadmap-board"][tabindex]').exists()).toBe(false)
  })

  it('switches tier from the tab strip', async () => {
    const wrapper = await mountPage(false)

    await wrapper.findAll('[role="tab"]')[1]!.trigger('click')

    expect(wrapper.text()).toContain('Merge Intervals')
    expect(wrapper.text()).not.toContain('HashMap / HashSet')
  })

  it('narrows the board with a state filter', async () => {
    const wrapper = await mountPage(true)

    const unpracticed = wrapper
      .findAll('button')
      .find((button) => button.text().startsWith('Sin practicar'))
    await unpracticed!.trigger('click')

    expect(wrapper.text()).toContain('Two Pointers')
    expect(wrapper.text()).not.toContain('HashMap / HashSet')
  })
})
