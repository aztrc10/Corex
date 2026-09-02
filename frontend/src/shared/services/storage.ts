const AUTH_TOKEN_KEY = 'corex.auth.token'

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
}
