import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'

const tierFive = { key: 'tier', label: 'Tier 5 · Especialista' }
const search = { key: 'pattern_name', label: '“hash”' }

function mountBar(active = [tierFive]) {
  return mount(BaseFilterBar, { props: { id: 'pattern-filters', collapsible: true, active } })
}

function toggle(wrapper: ReturnType<typeof mountBar>) {
  return wrapper.get('[aria-controls="pattern-filters"]')
}

describe('BaseFilterBar', () => {
  it('counts the filters in use on the folded toggle and lists each one', () => {
    const wrapper = mountBar([tierFive, search])

    expect(toggle(wrapper).text()).toBe('Filtros · 2')
    expect(toggle(wrapper).attributes('aria-label')).toBe('Filtros, 2 en uso')
    expect(wrapper.find('[aria-label="Quitar filtro Tier 5 · Especialista"]').exists()).toBe(true)
    expect(wrapper.find('[aria-label="Quitar filtro “hash”"]').exists()).toBe(true)
  })

  it('removes one filter from its tag, or all of them at once', async () => {
    const wrapper = mountBar([tierFive, search])

    await wrapper.get('[aria-label="Quitar filtro Tier 5 · Especialista"]').trigger('click')
    await wrapper.findAll('button').find((button) => button.text() === 'Limpiar')!.trigger('click')

    expect(wrapper.emitted('remove')).toEqual([['tier']])
    expect(wrapper.emitted('clear')).toHaveLength(1)
  })

  it('stops listing the tags once the panel is open, where the controls show them', async () => {
    const wrapper = mountBar()

    await toggle(wrapper).trigger('click')

    expect(wrapper.find('[aria-label^="Quitar filtro"]').exists()).toBe(false)
  })

  it('stays a plain "Filtros" toggle when nothing filters the list', () => {
    const wrapper = mountBar([])

    expect(toggle(wrapper).text()).toBe('Filtros')
    expect(wrapper.text()).not.toContain('Limpiar')
  })
})
