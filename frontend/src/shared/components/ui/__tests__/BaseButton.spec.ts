import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

import BaseButton from '@/shared/components/ui/BaseButton.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [{ path: '/reports/new', name: 'reports.create', component: { render: () => null } }],
})

describe('BaseButton', () => {
  it('acts as a button by default', () => {
    const button = mount(BaseButton, { slots: { default: 'Guardar' } })

    expect(button.element.tagName).toBe('BUTTON')
    expect(button.attributes('type')).toBe('button')
  })

  it('navigates as a real link when given a route', async () => {
    const button = mount(BaseButton, {
      props: { to: { name: 'reports.create' } },
      slots: { default: 'Registrar intento' },
      global: { plugins: [router] },
    })
    await router.isReady()

    expect(button.element.tagName).toBe('A')
    expect(button.attributes('href')).toBe('/reports/new')
    expect(button.attributes('type')).toBeUndefined()
    expect(button.attributes('disabled')).toBeUndefined()
  })
})
