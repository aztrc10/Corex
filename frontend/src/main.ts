import '@/assets/styles/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from '@/app/router'
import { initTheme } from '@/shared/services/theme'
import { authTokenStorage } from '@/shared/services/storage'
import { storeRegistry } from '@/shared/services/storeRegistry'
import { useAuthStore } from '@/features/auth/stores/authStore'

const app = createApp(App)

const pinia = createPinia()
pinia.use(storeRegistry)
app.use(pinia)

initTheme()

// Rehydrate the session (validate token via /auth/me, populate the store) before
// installing the router: installing it fires the first navigation, and the guards
// read `user.role` to resolve role-gated routes. Mounting later is not enough —
// a deep link to /admin would be evaluated against an empty store and bounce home.
const authStore = useAuthStore(pinia)

// Another tab signed in or out: re-bootstrap so this tab never keeps a stale role.
authTokenStorage.onExternalChange(() => window.location.reload())

authStore.bootstrap().finally(() => {
  app.use(router)
  app.mount('#app')
})
