import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import { createMemoryHistory, createRouter, type Router } from 'vue-router'

import AccountMenu from '@/features/auth/components/AccountMenu.vue'
import { useAuthStore } from '@/features/auth/stores/authStore'

const Page = { render: () => null }

let router: Router
let wrapper: VueWrapper | null = null

async function mountMenu() {
  router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/app', name: 'dashboard', component: Page },
      { path: '/app/account', name: 'account', component: Page },
      { path: '/login', name: 'login', component: Page },
    ],
  })
  await router.push('/app')
  await router.isReady()

  useAuthStore().user = {
    id: 1,
    name: 'Ada',
    username: null,
    email: 'ada@corex.app',
    role: 'user',
    has_completed_onboarding: true,
    practice: null,
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }

  wrapper = mount(AccountMenu, { global: { plugins: [router] }, attachTo: document.body })

  return wrapper
}

const trigger = () => wrapper!.get('button[aria-haspopup="menu"]')
const menu = () => wrapper!.find('[role="menu"]')

beforeEach(() => {
  setActivePinia(createPinia())
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = null
  document.body.innerHTML = ''
})

describe('AccountMenu', () => {
  it('opens on the trigger and lands focus on the first item', async () => {
    await mountMenu()
    expect(trigger().attributes('aria-expanded')).toBe('false')

    await trigger().trigger('click')
    await flushPromises()

    expect(trigger().attributes('aria-expanded')).toBe('true')
    expect(menu().exists()).toBe(true)
    expect(wrapper!.text()).toContain('ada@corex.app')
    expect(document.activeElement?.textContent).toContain('Mi cuenta')
  })

  it('closes on Escape and hands focus back to the trigger', async () => {
    await mountMenu()
    await trigger().trigger('click')
    await flushPromises()

    await menu().trigger('keydown', { key: 'Escape' })
    await flushPromises()

    expect(trigger().attributes('aria-expanded')).toBe('false')
    expect(document.activeElement).toBe(trigger().element)
  })

  it('cycles the items with the arrow keys', async () => {
    await mountMenu()
    await trigger().trigger('click')
    await flushPromises()

    await menu().trigger('keydown', { key: 'ArrowDown' })
    expect(document.activeElement?.textContent).toContain('Cerrar sesión')

    await menu().trigger('keydown', { key: 'ArrowDown' })
    expect(document.activeElement?.textContent).toContain('Mi cuenta')
  })

  it('closes when the user clicks elsewhere', async () => {
    await mountMenu()
    await trigger().trigger('click')
    await flushPromises()
    // vueuse drops a click that lands in the same task as the previous one.
    await new Promise((resolve) => setTimeout(resolve, 0))

    document.body.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }))
    document.body.dispatchEvent(new MouseEvent('click', { bubbles: true }))
    await flushPromises()

    expect(trigger().attributes('aria-expanded')).toBe('false')
  })

  it('signs out and sends the user to the login screen', async () => {
    await mountMenu()
    const logout = vi.spyOn(useAuthStore(), 'logout').mockResolvedValue()
    await trigger().trigger('click')
    await flushPromises()

    const signOut = wrapper!.findAll('[role="menuitem"]').find((item) =>
      item.text().includes('Cerrar sesión'),
    )!
    await signOut.trigger('click')
    await flushPromises()

    expect(logout).toHaveBeenCalledOnce()
    expect(router.currentRoute.value.name).toBe('login')
  })
})
