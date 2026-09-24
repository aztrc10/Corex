import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import RoadmapDetailWindow from '@/features/roadmap/components/RoadmapDetailWindow.vue'
import { PANEL_INSET, PANEL_W } from '@/features/roadmap/utils/board'

function mountWindow() {
  return mount(RoadmapDetailWindow, {
    props: { title: 'Union-Find' },
    slots: { default: '<p>cuerpo</p>' },
  })
}

describe('RoadmapDetailWindow', () => {
  it('shows the pattern name and its content', () => {
    const wrapper = mountWindow()

    expect(wrapper.text()).toContain('Union-Find')
    expect(wrapper.text()).toContain('cuerpo')
  })

  // The board reserves exactly this strip to scroll the selection out from under; if the window
  // drew itself at some other size the two would disagree and it would cover a column again.
  it('sits in the top-right corner at the width the board reserves for it', () => {
    const style = mountWindow().find('aside').attributes('style') ?? ''

    expect(style).toContain(`width: ${PANEL_W}px`)
    expect(style).toContain(`top: ${PANEL_INSET}px`)
    expect(style).toContain(`right: ${PANEL_INSET}px`)
  })

  it('emits close from its button', async () => {
    const wrapper = mountWindow()

    await wrapper.find('button[aria-label="Cerrar detalle"]').trigger('click')

    expect(wrapper.emitted('close')).toHaveLength(1)
  })
})
