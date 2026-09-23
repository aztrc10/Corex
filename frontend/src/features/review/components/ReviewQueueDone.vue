<script setup lang="ts">
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { plural } from '@/shared/utils/format'

defineProps<{ reviewed: number; skipped: number }>()
</script>

<template>
  <section
    class="mx-auto flex w-full max-w-[41.25rem] flex-col items-center gap-3 rounded-xl border border-hairline bg-surface px-4 py-8 text-center sm:px-6"
  >
    <i class="bi bi-check-circle-fill text-2xl text-success" aria-hidden="true" />
    <h2 class="text-[1.1875rem] font-semibold tracking-tight">Terminaste tu repaso</h2>
    <p class="text-[0.8125rem] text-on-surface-variant">
      <template v-if="reviewed > 0">
        Registraste
        <span class="tabular font-mono font-semibold text-on-surface">{{ reviewed }}</span>
        {{ plural(reviewed, 'repaso', 'repasos') }}.
      </template>
      <template v-else>No registraste ningún repaso esta vez.</template>
      <template v-if="skipped > 0">
        Dejaste
        <span class="tabular font-mono font-semibold text-on-surface">{{ skipped }}</span>
        para después.
      </template>
    </p>
    <div class="mt-1 flex flex-wrap items-center justify-center gap-2.5">
      <BaseButton
        icon="bi-speedometer2"
        icon-position="leading"
        @click="$router.push({ name: 'dashboard' })"
      >
        Volver al resumen
      </BaseButton>
      <BaseButton
        variant="ghost"
        icon="bi-clock-history"
        icon-position="leading"
        @click="$router.push({ name: 'reports' })"
      >
        Ver historial
      </BaseButton>
    </div>
  </section>
</template>
