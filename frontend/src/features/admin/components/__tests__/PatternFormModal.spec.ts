import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import PatternFormModal from '@/features/admin/components/PatternFormModal.vue'
import type { Pattern } from '@/features/admin/types/admin'

const twoHeaps: Pattern = {
  id: 27,
  pattern_name: 'Two Heaps',
  slug: 'two-heaps',
  tier: 3,
  track: 'both',
  description: null,
  sort_order: 0,
  created_at: '2026-09-01T10:00:00.000000Z',
  updated_at: '2026-09-01T10:00:00.000000Z',
}

function mountForm(model: Pattern | null = null) {
  return mount(PatternFormModal, {
    props: { open: true, model },
    global: { stubs: { teleport: true } },
  })
}

function segment(wrapper: ReturnType<typeof mountForm>, label: string) {
  const button = wrapper.findAll('button[type="button"]').find((item) => item.text() === label)
  if (!button) throw new Error(`No segment labelled ${label}`)

  return button
}

describe('PatternFormModal', () => {
  it('creates a pattern for both tracks unless another one is picked', async () => {
    const wrapper = mountForm()
    await wrapper.get('#pattern-name').setValue('XOR Basis')
    await segment(wrapper, '5').trigger('click')

    await wrapper.get('form').trigger('submit')
    await segment(wrapper, 'Competitiva').trigger('click')
    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')?.map(([payload]) => payload)).toEqual([
      { pattern_name: 'XOR Basis', tier: 5, track: 'both', description: null, sort_order: null },
      { pattern_name: 'XOR Basis', tier: 5, track: 'competitive', description: null, sort_order: null },
    ])
  })

  it('sends only the track when that is all the admin changed', async () => {
    const wrapper = mountForm(twoHeaps)

    await segment(wrapper, 'Entrevistas').trigger('click')
    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toEqual({ track: 'interview' })
  })
})
