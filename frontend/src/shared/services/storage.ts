const AUTH_TOKEN_KEY = 'corex.auth.token'
const SESSION_NOTICE_KEY = 'corex.auth.notice'

export const authTokenStorage = {
  get(): string | null {
    return localStorage.getItem(AUTH_TOKEN_KEY)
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

const ONBOARDING_SESSION_KEY = 'corex.onboarding.session'
/** Bump when the stored shape changes: an entry from another version is discarded, not guessed at. */
const ONBOARDING_SESSION_VERSION = 1

export type OnboardingSession = { stepId: string; patternSlug: string | null }

/**
 * Where the welcome tour stands, so a reload resumes it on the same step.
 *
 * `sessionStorage` on purpose: it survives a reload but not a new tab or a new login, and those
 * should start the tour over — the server still has it as not completed. Storage can throw in
 * private modes, and a tour that cannot persist must still run, so every access is guarded.
 */
export const onboardingSessionStorage = {
  get(): OnboardingSession | null {
    try {
      const raw = sessionStorage.getItem(ONBOARDING_SESSION_KEY)
      if (!raw) return null

      const parsed = JSON.parse(raw) as Partial<OnboardingSession> & { v?: number }
      if (parsed.v !== ONBOARDING_SESSION_VERSION || typeof parsed.stepId !== 'string') return null

      return {
        stepId: parsed.stepId,
        patternSlug: typeof parsed.patternSlug === 'string' ? parsed.patternSlug : null,
      }
    } catch {
      return null
    }
  },
  set(session: OnboardingSession) {
    try {
      sessionStorage.setItem(
        ONBOARDING_SESSION_KEY,
        JSON.stringify({ v: ONBOARDING_SESSION_VERSION, ...session }),
      )
    } catch {
      // Ignore: the tour runs without persistence; a reload just starts it again.
    }
  },
  clear() {
    try {
      sessionStorage.removeItem(ONBOARDING_SESSION_KEY)
    } catch {
      // Ignore, as above.
    }
  },
}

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
