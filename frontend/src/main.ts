import '@/assets/styles/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from '@/app/router'
import { initTheme } from '@/shared/services/theme'
import { restoreSession } from '@/shared/services/session'

const app = createApp(App)

app.use(createPinia())
app.use(router)

initTheme()

// Resolve auth state before mount so the app never renders unknown.
// Trade-off: if the backend is down the app never mounts — check the
// network tab for the first request rather than the components.
restoreSession().finally(() => {
  app.mount('#app')
})
