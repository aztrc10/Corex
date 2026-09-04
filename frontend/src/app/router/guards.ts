import type { RouteLocationNormalized } from 'vue-router'

import { authTokenStorage } from '@/shared/services/storage'
import { useAuthStore } from '@/features/auth/stores/authStore'

/**
 * Centralized access guard. Reads the token from storage (not the store) so a
 * hard refresh works before any store has hydrated. `requiresAuth` routes need
 * a token; `guestOnly` routes reject an authenticated visitor.
 */
export function authGuard(to: RouteLocationNormalized) {
  try {
    const store = useAuthStore()
    store.clearError()
  } catch {
    // Pinia not yet active in some isolated test environments.
  }

  const authed = Boolean(authTokenStorage.get())
  const requiresAuth = to.matched.some((r) => r.meta.requiresAuth)
  const guestOnly = to.matched.some((r) => r.meta.guestOnly)

  if (requiresAuth && !authed) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (guestOnly && authed) {
    return { name: 'home' }
  }
  return true
}
