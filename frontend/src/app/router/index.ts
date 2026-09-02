import { createRouter, createWebHistory } from 'vue-router'

import { authTokenStorage } from '@/shared/services/storage'
import EmptyLayout from '@/app/layouts/EmptyLayout.vue'

const routes = [
  {
    path: '/',
    component: EmptyLayout,
    children: [
      {
        path: '',
        name: 'home',
        component: () => import('@/features/health/pages/HealthPage.vue'),
      },
    ],
  },
  // Auth routes (AuthLayout, guestOnly) and app routes (AppLayout, requiresAuth)
  // are added when those features land.
  { path: '/:pathMatch(.*)*', redirect: { name: 'home' } },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

// Single centralized guard. Reads the token from storage (not the store) so a
// hard refresh works before any store has hydrated.
router.beforeEach((to) => {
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
})

export default router
