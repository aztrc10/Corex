import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'

import AccountProfileCard from '@/features/auth/components/AccountProfileCard.vue'
import type { User } from '@/features/auth/services/authService'

// Midday UTC, so the calendar date is the same in any test time zone.
const NOW = '2026-09-16T12:00:00Z'

const learner: User = {
  id: 1,
  name: 'Usuario Corex',
  username: 'usuario',
  email: 'user@corex.test',
  role: 'user',
  has_completed_onboarding: true,
  practice: null,
  last_login_at: '2026-09-16T10:00:00.000000Z',
  created_at: '2026-09-02T12:00:00.000000Z',
}

function mountCard(user: Partial<User> = {}) {
  return mount(AccountProfileCard, { props: { user: { ...learner, ...user } } })
}

function row(wrapper: ReturnType<typeof mountCard>, label: string): string {
  const term = wrapper.findAll('dt').find((dt) => dt.text() === label)

  return term?.element.nextElementSibling?.textContent?.trim() ?? ''
}

describe('AccountProfileCard', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date(NOW))
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('shows the profile with initials, handle, verified email, role and dates', () => {
    const wrapper = mountCard()

    expect(wrapper.text()).toContain('UC')
    expect(wrapper.text()).toContain('@usuario')
    expect(row(wrapper, 'Correo')).toContain('user@corex.test')
    expect(row(wrapper, 'Correo')).toContain('Verificado')
    expect(row(wrapper, 'Rol')).toBe('Usuario')
    expect(row(wrapper, 'Miembro desde')).toBe('2 sep 2026')
    expect(row(wrapper, 'Último acceso')).toBe('hace 2 horas')
  })

  it('names the admin role in Spanish', () => {
    expect(row(mountCard({ role: 'admin' }), 'Rol')).toBe('Administrador')
  })

  it('shows a dash before the first login and no handle without a username', () => {
    const wrapper = mountCard({ last_login_at: null, username: null })

    const name = wrapper.findAll('span').find((span) => span.text() === 'Usuario Corex')

    expect(row(wrapper, 'Último acceso')).toBe('—')
    expect(name?.element.parentElement?.textContent?.trim()).toBe('Usuario Corex')
  })
})
