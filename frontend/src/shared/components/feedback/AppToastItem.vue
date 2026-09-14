<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import type { Toast } from '@/shared/composables/useToast'

const props = defineProps<{ toast: Toast }>()
const emit = defineEmits<{ dismiss: [] }>()

const variants: Record<string, string> = {
  success: 'border-success/40 bg-success/10 text-success',
  danger: 'border-danger/40 bg-danger/10 text-danger',
  info: 'border-primary/30 bg-primary/10 text-primary-accent',
}
const icons: Record<string, string> = {
  success: 'bi-check-circle',
  danger: 'bi-exclamation-octagon',
  info: 'bi-info-circle',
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
    class="pointer-events-auto flex max-w-sm items-start gap-2.5 rounded-md border px-4 py-3 text-xs shadow-lg"
    :class="variants[toast.variant]"
  >
    <i :class="['bi', icons[toast.variant], 'mt-px shrink-0']" aria-hidden="true" />
    <span class="flex-1">{{ toast.message }}</span>
    <button
      type="button"
      aria-label="Cerrar"
      class="ml-1 shrink-0 opacity-70 transition hover:opacity-100"
      @click="emit('dismiss')"
    >
      <i class="bi bi-x-lg text-[0.625rem]" aria-hidden="true" />
    </button>
  </div>
</template>
