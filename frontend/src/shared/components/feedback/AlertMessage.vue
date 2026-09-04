<script setup lang="ts">
withDefaults(
  defineProps<{
    message?: string
    variant?: 'danger' | 'success' | 'info'
  }>(),
  { message: '', variant: 'danger' },
)

const variants: Record<string, string> = {
  danger: 'border-danger/40 bg-danger/10 text-danger',
  success: 'border-success/40 bg-success/10 text-success',
  info: 'border-primary/30 bg-primary/10 text-primary-accent',
}
</script>

<template>
  <div v-if="message" role="alert" class="rounded-md border px-4 py-3 text-xs" :class="variants[variant]">
    {{ message }}
  </div>
</template>
