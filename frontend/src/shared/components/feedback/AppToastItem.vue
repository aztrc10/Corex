<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'

import type { Toast } from '@/shared/composables/useToast'

const props = defineProps<{ toast: Toast }>()
const emit = defineEmits<{ dismiss: [] }>()

const bars: Record<string, string> = {
  success: 'border-l-success',
  danger: 'border-l-danger',
  info: 'border-l-primary',
}

const icons: Record<string, string> = {
  success: 'bi-check-circle text-success',
  danger: 'bi-exclamation-octagon text-danger',
  info: 'bi-info-circle text-primary',
}

let timer: ReturnType<typeof setTimeout> | undefined

onMounted(() => {
  if (props.toast.durationMs > 0) {
    timer = setTimeout(() => emit('dismiss'), props.toast.durationMs)
  }
})
onUnmounted(() => clearTimeout(timer))
</script>

<template>
  <div
    role="status"
    class="pointer-events-auto flex w-full max-w-[calc(100vw-2rem)] items-start gap-3 rounded-lg border border-l-3 border-hairline bg-surface px-3.5 py-3 text-on-surface shadow-[0_10px_30px_rgba(0,0,0,0.18)] md:w-80"
    :class="bars[toast.variant]"
  >
    <i
      :class="['bi', icons[toast.variant], 'mt-px shrink-0 text-[0.8125rem]']"
      aria-hidden="true"
    />
    <div class="min-w-0 flex-1">
      <p class="text-[0.78125rem] font-semibold">{{ toast.message }}</p>
      <p v-if="toast.detail" class="mt-0.5 text-[0.6875rem] text-on-surface-variant">
        {{ toast.detail }}
      </p>
    </div>
    <button
      type="button"
      aria-label="Cerrar"
      class="-my-2 inline-flex h-10 w-10 shrink-0 items-center justify-center text-on-surface-variant transition hover:text-on-surface sm:my-0 sm:mt-0.5 sm:h-auto sm:w-auto"
      @click="emit('dismiss')"
    >
      <i class="bi bi-x-lg text-[0.625rem]" aria-hidden="true" />
    </button>
  </div>
</template>
