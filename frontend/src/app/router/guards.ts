import type { RouteLocationNormalized } from 'vue-router'

import { authTokenStorage } from '@/shared/services/storage'
import { useAuthStore } from '@/features/auth/stores/authStore'

/**
 * Centralized access guard. Reads the token from storage (not the store) so a
 * hard refresh works before any store has hydrated. `requiresAuth` routes need
 * a token; `guestOnly` routes reject an authenticated visitor; `admin` routes
 * additionally require the admin role.
 */
export function authGuard(to: RouteLocationNormalized) {
  let role: string | null = null

  try {
    const store = useAuthStore()
    store.clearError()
    role = store.user?.role ?? null
  } catch {
    // Pinia not yet active in some isolated test environments.
  }

  const authed = Boolean(authTokenStorage.get())
  const requiresAuth = to.matched.some((r) => r.meta.requiresAuth)
  const requiresAdmin = to.matched.some((r) => r.meta.admin)
  const guestOnly = to.matched.some((r) => r.meta.guestOnly)

  if (requiresAuth && !authed) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (guestOnly && authed) {
    return { name: 'dashboard' }
  }
  // main.ts awaits the session bootstrap before installing the router, so the role
  // is already resolved on the first navigation. An unresolved user is non-admin.
  if (requiresAdmin && role !== 'admin') {
    return { name: 'dashboard' }
  }
  return true
}
