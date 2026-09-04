import { createRouter, createWebHistory } from 'vue-router'

import { authGuard } from '@/app/router/guards'
import EmptyLayout from '@/app/layouts/EmptyLayout.vue'
import AuthLayout from '@/app/layouts/AuthLayout.vue'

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
  {
    path: '/auth',
    component: AuthLayout,
    meta: { guestOnly: true },
    children: [
      {
        path: 'login',
        name: 'login',
        component: () => import('@/features/auth/pages/LoginPage.vue'),
      },
      {
        path: 'register',
        name: 'register',
        component: () => import('@/features/auth/pages/RegisterPage.vue'),
      },
    ],
  },
  // App routes (AppLayout, requiresAuth) are added when those features land.
  { path: '/:pathMatch(.*)*', redirect: { name: 'home' } },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

router.beforeEach(authGuard)

export default router
