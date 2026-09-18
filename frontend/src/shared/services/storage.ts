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
