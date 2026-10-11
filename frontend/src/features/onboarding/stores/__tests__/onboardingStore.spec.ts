import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'

import { onboardingSessionStorage } from '@/shared/services/storage'
import { useAuthStore } from '@/features/auth/stores/authStore'
import * as onboardingService from '@/features/onboarding/services/onboardingService'
import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore'
import type { User } from '@/features/auth/services/authService'

vi.mock('@/features/onboarding/services/onboardingService')

function signedInAs(overrides: Partial<User> = {}) {
  useAuthStore().user = {
    id: 1,
    name: 'Ada',
    username: null,
    email: 'ada@corex.app',
    role: 'user',
    has_completed_onboarding: false,
    practice: null,
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
    ...overrides,
  }

  return useOnboardingStore()
}

const indexOf = (store: ReturnType<typeof useOnboardingStore>, id: string) =>
  store.steps.findIndex((step) => step.id === id)

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
  sessionStorage.clear()
  vi.mocked(onboardingService.complete).mockResolvedValue(
    {} as Awaited<ReturnType<typeof onboardingService.complete>>,
  )
})

describe('onboardingStore — who sees it', () => {
  it('starts for an account that has never seen it', () => {
    const store = signedInAs()

    store.start()

    expect(store.active).toBe(true)
    expect(store.stepIndex).toBe(0)
  })

  it('stays shut for an account that completed it, for an admin, and with no session', () => {
    signedInAs({ has_completed_onboarding: true }).start()
    expect(useOnboardingStore().active).toBe(false)

    setActivePinia(createPinia())
    signedInAs({ role: 'admin' }).start()
    expect(useOnboardingStore().active).toBe(false)

    setActivePinia(createPinia())
    useOnboardingStore().start()
    expect(useOnboardingStore().active).toBe(false)
  })

  it('does not restart once dismissed', () => {
    const store = signedInAs()
    store.start()
    store.end()

    store.start()

    expect(store.active).toBe(false)
  })
})

describe('onboardingStore — the steps of the user’s goal', () => {
  it('walks the steps the user’s goal adds', () => {
    const store = signedInAs({
      practice: { goal: 'competitive', level: 'advanced', platforms: ['codeforces'], ratings: {}, known_pattern_ids: [], target_tier: 3 },
    })

    store.start()

    expect(store.total).toBe(14)
    expect(indexOf(store, 'goal-competitive-progress')).toBe(indexOf(store, 'curve') + 1)
    store.goTo(store.total + 5)
    expect(store.isLast).toBe(true)
  })

  it('starts over on resuming a step another goal added', () => {
    onboardingSessionStorage.set({ stepId: 'goal-competitive-rating', patternSlug: null })
    const store = signedInAs({
      practice: { goal: 'interview', level: 'beginner', platforms: ['leetcode'], ratings: {}, known_pattern_ids: [] },
    })

    store.start()

    expect(store.total).toBe(13)
    expect(store.stepIndex).toBe(0)
  })
})

describe('onboardingStore — surviving a reload', () => {
  it('persists the step id as it moves', () => {
    const store = signedInAs()
    store.start()

    store.next()
    store.next()

    expect(onboardingSessionStorage.get()).toEqual({ stepId: 'catalogue', patternSlug: null })
  })

  it('resumes on the saved step, with the pattern it had learned', () => {
    onboardingSessionStorage.set({ stepId: 'pattern-progress', patternSlug: 'two-pointers' })
    const store = signedInAs()

    store.start()

    expect(store.step?.id).toBe('pattern-progress')
    expect(store.patternSlug).toBe('two-pointers')
  })

  // A reordered or renamed step list must never resume somewhere the user was not.
  it('starts over when the saved step no longer exists', () => {
    onboardingSessionStorage.set({ stepId: 'a-step-that-was-removed', patternSlug: 'x' })
    const store = signedInAs()

    store.start()

    expect(store.stepIndex).toBe(0)
    expect(store.patternSlug).toBeNull()
  })

  it('starts over when the saved entry is from another version', () => {
    sessionStorage.setItem(
      'corex.onboarding.session',
      JSON.stringify({ v: 99, stepId: 'roadmap', patternSlug: null }),
    )
    const store = signedInAs()

    store.start()

    expect(store.stepIndex).toBe(0)
  })

  it('clears the saved step when it ends', () => {
    const store = signedInAs()
    store.start()
    store.next()

    store.end()

    expect(onboardingSessionStorage.get()).toBeNull()
  })
})

describe('onboardingStore — moving', () => {
  it('walks forward and back without running off either end', () => {
    const store = signedInAs()
    store.start()

    store.prev()
    expect(store.stepIndex).toBe(0)

    store.goTo(99)
    expect(store.isLast).toBe(true)
  })

  it('closes itself after the last step and records it', async () => {
    const store = signedInAs()
    store.start()
    store.goTo(store.total - 1)

    store.next()

    expect(store.active).toBe(false)
    await flushPromises()
    expect(onboardingService.complete).toHaveBeenCalledOnce()
  })

  // The flip has to land before the request, or a remount would reopen the tour meanwhile.
  it('marks the account locally before the request goes out', async () => {
    const store = signedInAs()
    const auth = useAuthStore()
    vi.mocked(onboardingService.complete).mockImplementation(() => {
      expect(auth.user?.has_completed_onboarding).toBe(true)

      return Promise.resolve({} as Awaited<ReturnType<typeof onboardingService.complete>>)
    })
    store.start()

    store.end()
    await flushPromises()

    expect(onboardingService.complete).toHaveBeenCalledOnce()
  })

  it('stays closed for the session when the request fails', async () => {
    const store = signedInAs()
    vi.mocked(onboardingService.complete).mockRejectedValue(new Error('offline'))
    store.start()

    store.end()
    await flushPromises()

    expect(store.active).toBe(false)
    expect(store.dismissed).toBe(true)
  })

  it('pauses and resumes without losing the step', () => {
    const store = signedInAs()
    store.start()
    store.goTo(indexOf(store, 'schedule'))

    store.pause()
    expect(store.paused).toBe(true)
    expect(store.demo).toBeNull()

    store.resume()
    expect(store.step?.id).toBe('schedule')
    expect(store.demo).toBe('schedule')
  })
})

describe('onboardingStore — the pattern for the detail steps', () => {
  it('keeps the first slug the catalogue offers, and persists it', () => {
    const store = signedInAs()
    store.start()

    store.providePattern('two-pointers')
    store.providePattern('sliding-window')

    expect(store.patternSlug).toBe('two-pointers')
    expect(onboardingSessionStorage.get()?.patternSlug).toBe('two-pointers')
  })

  it('ignores it while the tour is not running', () => {
    const store = signedInAs()

    store.providePattern('two-pointers')

    expect(store.patternSlug).toBeNull()
  })
})
