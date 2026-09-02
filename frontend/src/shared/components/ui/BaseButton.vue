<script setup lang="ts">
withDefaults(
  defineProps<{
    variant?: 'primary' | 'ghost' | 'danger'
    loading?: boolean
    block?: boolean
    icon?: string
    type?: 'button' | 'submit' | 'reset'
  }>(),
  { variant: 'primary', loading: false, block: false, icon: '', type: 'button' },
)

const variants: Record<string, string> = {
  primary: 'bg-app-primary text-app-primary-fg hover:opacity-90',
  ghost: 'bg-transparent text-app-fg border border-app-border hover:bg-app-bg',
  danger: 'bg-app-danger text-white hover:opacity-90',
}
</script>

<template>
  <button
    :type="type"
    :disabled="loading"
    class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 font-semibold transition disabled:cursor-default disabled:opacity-60"
    :class="[variants[variant], { 'w-full': block }]"
  >
    <span
      v-if="loading"
      class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"
    />
    <i v-else-if="icon" :class="['bi', icon]" />
    <slot />
  </button>
</template>
