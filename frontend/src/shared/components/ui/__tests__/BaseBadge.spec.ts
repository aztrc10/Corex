import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import RetentionBar from '@/shared/components/ui/RetentionBar.vue'

describe('BaseBadge', () => {
  it('keeps the uppercase micro label by default', () => {
    const badge = mount(BaseBadge, { slots: { default: 'Nuevo' } })
    expect(badge.classes()).toEqual(expect.arrayContaining(['uppercase', 'text-micro', 'rounded-md']))
  })

  it('renders a sentence-case tag at the xs size', () => {
    const badge = mount(BaseBadge, { props: { size: 'xs' }, slots: { default: 'Two Pointers' } })
    expect(badge.classes()).toEqual(expect.arrayContaining(['text-xs', 'rounded-sm']))
    expect(badge.classes()).not.toContain('uppercase')
  })
})

describe('RetentionBar', () => {
  it('plays its entrance unless the caller drives the fill', () => {
    const animated = mount(RetentionBar, { props: { retention: 0.5, tone: 'telemetry' } })
    expect(animated.find('.meter-fill').exists()).toBe(true)
    const driven = mount(RetentionBar, {
      props: { retention: 0.5, tone: 'telemetry', animate: false },
    })
    expect(driven.find('.meter-fill').exists()).toBe(false)
    expect(driven.get('span > span').attributes('style')).toContain('width: 50%')
  })
})
