import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

import * as practiceService from '@/features/practice/services/practiceService'
import { usePracticeStore } from '@/features/practice/stores/practiceStore'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { User } from '@/features/auth/services/authService'
import type { PracticeProfile } from 'types/practice'

vi.mock('@/features/practice/services/practiceService')

const profile: PracticeProfile = {
  goal: 'competitive',
  level: 'advanced',
  platforms: ['codeforces', 'cses'],
  ratings: { codeforces: 1700 },
  known_pattern_ids: [3],
}

const user: User = {
  id: 1,
  name: 'Ada Lovelace',
  username: null,
  email: 'ada@corex.app',
  role: 'user',
  has_completed_onboarding: false,
  practice: null,
  last_login_at: null,
  created_at: '2026-01-01T00:00:00.000000Z',
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  useAuthStore().user = { ...user }
})

describe('practiceStore', () => {
  it('saves the profile and puts the refreshed user in session', async () => {
    vi.mocked(practiceService.save).mockResolvedValue({
      data: { message: 'Perfil de práctica guardado.', data: { ...user, practice: profile } },
    } as Awaited<ReturnType<typeof practiceService.save>>)
    const store = usePracticeStore()

    const saved = await store.save(profile)

    expect(saved).toBe(true)
    expect(practiceService.save).toHaveBeenCalledWith(profile)
    expect(store.profile).toEqual(profile)
    expect([...store.knownIds]).toEqual([3])
  })

  it('keeps the field errors of a rejected profile and leaves the session untouched', async () => {
    vi.mocked(practiceService.save).mockRejectedValue({
      response: {
        status: 422,
        data: { errors: { platforms: ['Elige al menos un juez en el que practicas.'] } },
      },
    })
    const store = usePracticeStore()

    const saved = await store.save({ ...profile, platforms: [] })

    expect(saved).toBe(false)
    expect(store.fieldErrors).toEqual({ platforms: ['Elige al menos un juez en el que practicas.'] })
    expect(store.profile).toBeNull()
  })

  it('reports any other failure as a general error', async () => {
    vi.mocked(practiceService.save).mockRejectedValue({
      response: { status: 503, data: { detail: 'El servicio no está disponible.' } },
    })
    const store = usePracticeStore()

    await store.save(profile)

    expect(store.error).toBe('El servicio no está disponible.')
    expect(store.saving).toBe(false)
  })
})
