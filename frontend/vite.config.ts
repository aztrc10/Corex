import { fileURLToPath, URL } from 'node:url'

import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  // Empty prefix filter so the config can read VITE_* at startup.
  // import.meta.env is not available here.
  const env = loadEnv(mode, process.cwd(), '')

  // The SPA must never render inside another site's frame (clickjacking). Production hosting
  // must send the same headers for dist/index.html; these make dev and preview behave alike.
  const antiFramingHeaders = {
    'X-Frame-Options': 'DENY',
    'Content-Security-Policy': "frame-ancestors 'none'",
  }

  return {
    plugins: [
      vue(),
      vueDevTools(),
      tailwindcss(),
    ],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
        types: fileURLToPath(new URL('./types', import.meta.url)),
      },
    },
    server: {
      host: '127.0.0.1',
      port: 5173,
      headers: antiFramingHeaders,
      proxy: {
        '/api': {
          target: env.VITE_API_PROXY_TARGET || 'http://127.0.0.1:8000',
          changeOrigin: true,
        },
        // Uploaded files live on the backend (public disk + storage:link),
        // served at /storage/... Proxy it so <img src="/storage/..."> resolves in dev.
        '/storage': {
          target: env.VITE_API_PROXY_TARGET || 'http://127.0.0.1:8000',
          changeOrigin: true,
        },
      },
    },
    preview: {
      headers: antiFramingHeaders,
    },
  }
})
