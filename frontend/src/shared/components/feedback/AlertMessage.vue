<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'

const props = withDefaults(
  defineProps<{
    message?: string
    title?: string
    icon?: string
    variant?: 'danger' | 'success' | 'info'
    /** If true, renders a close button (✕). */
    dismissible?: boolean
    /** Auto-dismiss after this many ms. 0 disables. */
    autoDismissMs?: number
  }>(),
  { message: '', title: '', icon: '', variant: 'danger', dismissible: false, autoDismissMs: 0 },
)

const emit = defineEmits<{ dismiss: [] }>()
const hidden = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined

function dismiss() {
  hidden.value = true
  emit('dismiss')
}

onMounted(() => {
  if (props.autoDismissMs > 0) {
    timer = setTimeout(dismiss, props.autoDismissMs)
  }
})
onUnmounted(() => clearTimeout(timer))

const variants: Record<string, string> = {
  danger: 'border-danger/40 bg-danger/10 text-danger',
  success: 'border-success/40 bg-success/10 text-success',
  info: 'border-primary/30 bg-primary/10 text-primary-accent',
}
</script>

<template>
  <div
    v-if="!hidden && (message || title || $slots.default)"
    role="alert"
    class="flex items-start gap-2.5 rounded-md border px-4 py-3 text-xs"
    :class="variants[variant]"
  >
    <i v-if="icon" :class="['bi', icon, 'mt-px shrink-0']" aria-hidden="true" />
    <span class="flex-1">
      <strong v-if="title" class="font-semibold">{{ title }}</strong>
      <span v-if="title && message"> </span>
      <slot>{{ message }}</slot>
    </span>
    <button
      v-if="dismissible"
      type="button"
      aria-label="Cerrar"
      class="-my-2 ml-1 inline-flex h-10 w-10 shrink-0 items-center justify-center opacity-70 transition hover:opacity-100 sm:my-0 sm:h-auto sm:w-auto"
      @click="dismiss"
    >
      <i class="bi bi-x-lg text-[0.625rem]" aria-hidden="true" />
    </button>
  </div>
</template>
