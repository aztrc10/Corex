<script setup lang="ts">
withDefaults(
  defineProps<{
    message?: string
    variant?: 'danger' | 'success' | 'info'
  }>(),
  { message: '', variant: 'danger' },
)

const variants: Record<string, string> = {
  danger: 'border-app-danger/40 bg-app-danger/10 text-app-danger',
  success: 'border-app-success/40 bg-app-success/10 text-app-success',
  info: 'border-app-border bg-app-surface text-app-fg',
}
</script>

<template>
  <div
    v-if="message"
    role="alert"
    class="rounded-lg border px-4 py-3 text-sm"
    :class="variants[variant]"
  >
    {{ message }}
  </div>
</template>
