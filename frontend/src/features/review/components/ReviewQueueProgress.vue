<script setup lang="ts">
import { computed } from 'vue'

/** `done` counts finished steps, so the bar starts empty and fills as each one is reviewed. */
const props = defineProps<{ done: number; total: number }>()

const percent = computed(() => (props.total === 0 ? 0 : (props.done / props.total) * 100))
</script>

<template>
  <div class="flex flex-col gap-2">
    <div class="flex items-baseline justify-between gap-3">
      <p class="field-label">Repaso guiado</p>
      <p class="tabular font-mono text-xs text-on-surface-variant">
        Paso <span class="font-semibold text-on-surface">{{ done + 1 }}</span> de {{ total }}
      </p>
    </div>
    <span
      class="block h-1.25 overflow-hidden rounded-sm bg-on-surface/10"
      role="progressbar"
      :aria-valuenow="done"
      aria-valuemin="0"
      :aria-valuemax="total"
      aria-label="Progreso del repaso guiado"
    >
      <span class="meter-fill block h-full bg-primary" :style="{ width: `${percent}%` }" />
    </span>
  </div>
</template>
