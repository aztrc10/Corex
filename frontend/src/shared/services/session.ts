import { apiClient } from './apiClient'
import { authTokenStorage } from './storage'

/**
 * Read the stored token and, if present, resolve the current user against
 * the backend. On failure, clear the token.
 *
 * Called before mount so the app never renders in an unknown auth state.
 */
export async function restoreSession(): Promise<void> {
  const token = authTokenStorage.get()

  if (!token) {
    return
  }

  try {
    await apiClient.get('/auth/me')
  } catch {
    authTokenStorage.clear()
  }
}
