const AUTH_TOKEN_KEY = 'corex.auth.token'
const SESSION_NOTICE_KEY = 'corex.auth.notice'

export const authTokenStorage = {
  get(): string | null {
    // The build renders public pages with no browser storage: a visitor there has no session.
    return import.meta.env.SSR ? null : localStorage.getItem(AUTH_TOKEN_KEY)
  },
  set(token: string) {
    localStorage.setItem(AUTH_TOKEN_KEY, token)
  },
  clear() {
    localStorage.removeItem(AUTH_TOKEN_KEY)
  },
  // Fires when another tab signs in or out (`key === null` means storage was cleared).
  onExternalChange(callback: () => void) {
    window.addEventListener('storage', (event) => {
      if (event.key === AUTH_TOKEN_KEY || event.key === null) callback()
    })
  },
}

/**
 * One JSON entry in `sessionStorage`, stamped with a version: bump it when the stored shape changes,
 * and an entry from another version reads as absent instead of being guessed at. `parse` gets the
 * stored object and returns null for anything it does not trust. Storage can throw in private
 * modes, and what lives here is only ever a convenience, so every access is guarded.
 */
export function versionedSessionEntry<T extends object>(
  key: string,
  version: number,
  parse: (stored: Record<string, unknown>) => T | null,
) {
  return {
    get(): T | null {
      try {
        const raw = sessionStorage.getItem(key)
        if (!raw) return null

        const stored = JSON.parse(raw) as Record<string, unknown>

        return stored.v === version ? parse(stored) : null
      } catch {
        return null
      }
    },
    set(value: T) {
      try {
        sessionStorage.setItem(key, JSON.stringify({ v: version, ...value }))
      } catch {
        // Ignore: the app runs on without it.
      }
    },
    clear() {
      try {
        sessionStorage.removeItem(key)
      } catch {
        // Ignore, as above.
      }
    },
  }
}

export type OnboardingSession = { stepId: string; patternSlug: string | null }

/**
 * Where the welcome tour stands, so a reload resumes it on the same step.
 *
 * `sessionStorage` on purpose: it survives a reload but not a new tab or a new login, and those
 * should start the tour over — the server still has it as not completed.
 */
export const onboardingSessionStorage = versionedSessionEntry<OnboardingSession>(
  'corex.onboarding.session',
  1,
  (stored) =>
    typeof stored.stepId === 'string'
      ? {
          stepId: stored.stepId,
          patternSlug: typeof stored.patternSlug === 'string' ? stored.patternSlug : null,
        }
      : null,
)

// The API's reason for ending a session, kept across the hard redirect to login and read once.
export const sessionNoticeStorage = {
  set(message: string) {
    sessionStorage.setItem(SESSION_NOTICE_KEY, message)
  },
  take(): string | null {
    const message = sessionStorage.getItem(SESSION_NOTICE_KEY)
    sessionStorage.removeItem(SESSION_NOTICE_KEY)
    return message
  },
}
