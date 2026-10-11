import type { RouteLocationNormalized, RouteLocationRaw } from 'vue-router'

import { authTokenStorage } from '@/shared/services/storage'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { UserRole } from '@/features/auth/services/authService'

/** Landing route of each role's own shell: admins never enter `/app`, users never enter `/admin`. */
export function homeRouteFor(role: UserRole | null): RouteLocationRaw {
  return { name: role === 'admin' ? 'admin.dashboard' : 'dashboard' }
}

/**
 * Centralized access guard. A visitor is authenticated only with a stored token
 * AND a resolved user (main.ts awaits the session bootstrap before installing the
 * router). `requiresAuth` routes need that session; `guestOnly` routes send it to
 * its role home; a route whose `meta.role` differs from the user's role does too. A user who
 * has not answered the practice setup is taken there first, since it decides what they see.
 */
export function authGuard(to: RouteLocationNormalized) {
  const store = useAuthStore()
  store.clearError()
  const role = store.user?.role ?? null

  // A token whose user could not be resolved is not a session: it goes to login,
  // which also keeps role routes from bouncing between the two shells.
  const authed = Boolean(authTokenStorage.get()) && role !== null
  const requiresAuth = to.matched.some((r) => r.meta.requiresAuth)
  const guestOnly = to.matched.some((r) => r.meta.guestOnly)
  const requiredRole = to.matched.find((r) => r.meta.role)?.meta.role

  if (requiresAuth && !authed) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (guestOnly && authed) {
    return homeRouteFor(role)
  }
  if (requiredRole && requiredRole !== role) {
    store.setAccessNotice('No tienes permisos para acceder a esa sección.');
    return homeRouteFor(role)
  }
  if (requiredRole === 'user' && store.user?.practice === null && to.name !== 'practice.setup') {
    return { name: 'practice.setup', query: to.name === 'dashboard' ? {} : { redirect: to.fullPath } }
  }
  // The setup runs once: the known patterns are only chosen there, so it cannot be gone through again.
  if (to.name === 'practice.setup' && store.user?.practice) {
    return homeRouteFor(role)
  }
  return true
}
