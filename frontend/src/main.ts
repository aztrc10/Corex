import '@/assets/styles/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { createWebHistory } from 'vue-router'

import App from './App.vue'
import { createAppRouter } from '@/app/router'
import { authGuard } from '@/app/router/guards'
import { syncDocumentTitle } from '@/app/router/title'
import { initTheme } from '@/shared/services/theme'
import { authTokenStorage } from '@/shared/services/storage'
import { storeRegistry } from '@/shared/services/storeRegistry'
import { useAuthStore } from '@/features/auth/stores/authStore'

const app = createApp(App)

const pinia = createPinia()
pinia.use(storeRegistry)
app.use(pinia)

initTheme()

const router = createAppRouter(createWebHistory(import.meta.env.BASE_URL))
router.beforeEach(authGuard)
router.afterEach(syncDocumentTitle)

// Rehydrate the session (validate token via /auth/me, populate the store) before
// installing the router: installing it fires the first navigation, and the guards
// read `user.role` to resolve role-gated routes. Mounting later is not enough —
// a deep link to /admin would be evaluated against an empty store and bounce home.
const authStore = useAuthStore(pinia)

// Another tab signed in or out: re-bootstrap so this tab never keeps a stale role.
authTokenStorage.onExternalChange(() => window.location.reload())

authStore.bootstrap().finally(async () => {
  app.use(router)
  // A public page arrives prerendered, and mounting replaces that markup: waiting for the first
  // route's code makes the swap happen in one frame instead of flashing an empty page. A failed
  // first navigation still mounts, as it did before.
  await router.isReady().catch(() => undefined)
  const root = document.getElementById('app')
  app.mount('#app')
  // Only the first mount finds the page already painted (see useLandingMotion).
  root?.removeAttribute('data-prerendered')
})
