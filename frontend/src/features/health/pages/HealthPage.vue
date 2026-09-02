<script setup lang="ts">
import { onMounted } from 'vue'
import { storeToRefs } from 'pinia'

import { useHealthStore } from '@/features/health/stores/healthStore'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'

const store = useHealthStore()
const { status, data, error } = storeToRefs(store)

onMounted(store.check)
</script>

<template>
  <div class="grid min-h-screen w-full place-items-center px-6">
    <section
      class="w-full max-w-md rounded-app border border-app-border bg-app-surface p-7 shadow-sm"
    >
      <h1 class="text-2xl font-bold tracking-tight">Corex</h1>
      <p class="mt-1 mb-5 text-sm text-app-muted">Frontend ↔ API connectivity check</p>

      <div v-if="status === 'loading'" class="flex items-center gap-2 text-app-muted">
        <span class="h-2.5 w-2.5 rounded-full bg-app-muted" />
        Contacting the API…
      </div>

      <div v-else-if="status === 'ok'" class="space-y-4">
        <div class="flex items-center gap-2 font-semibold text-app-success">
          <span class="h-2.5 w-2.5 rounded-full bg-app-success" />
          API reachable via Vite proxy
        </div>
        <dl class="space-y-2 text-sm">
          <div class="flex justify-between rounded-lg bg-app-bg px-3 py-2">
            <dt class="text-app-muted">Service</dt>
            <dd class="font-semibold">{{ data?.service }}</dd>
          </div>
          <div class="flex justify-between rounded-lg bg-app-bg px-3 py-2">
            <dt class="text-app-muted">Database</dt>
            <dd class="font-semibold">{{ data?.db }}</dd>
          </div>
          <div class="flex justify-between gap-4 rounded-lg bg-app-bg px-3 py-2">
            <dt class="text-app-muted">Checked</dt>
            <dd class="break-all text-right font-semibold">{{ data?.timestamp }}</dd>
          </div>
        </dl>
      </div>

      <div v-else-if="status === 'error'" class="space-y-3">
        <AlertMessage :message="error" variant="danger" />
        <p class="text-sm text-app-muted">
          ¿Backend arriba? <code class="rounded bg-app-bg px-1.5 py-0.5">cd backend &amp;&amp; php artisan serve</code>
        </p>
      </div>

      <BaseButton class="mt-6" block :loading="status === 'loading'" @click="store.check">
        Re-check
      </BaseButton>
    </section>
  </div>
</template>
