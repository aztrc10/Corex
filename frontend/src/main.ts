import '@/assets/styles/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from '@/app/router'
import { initTheme } from '@/shared/services/theme'
import { useAuthStore } from '@/features/auth/stores/authStore'

const app = createApp(App)

const pinia = createPinia()
app.use(pinia)
app.use(router)

initTheme()

// Rehydrate the session before mount (validate token via /auth/me, populate the
// store) so the app never renders in an unknown auth state.
const authStore = useAuthStore(pinia)
authStore.bootstrap().finally(() => {
  app.mount('#app')
})
