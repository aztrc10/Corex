<script setup lang="ts">
withDefaults(
  defineProps<{
    variant?: 'primary' | 'ghost' | 'danger'
    loading?: boolean
    disabled?: boolean
    block?: boolean
    icon?: string
    type?: 'button' | 'submit' | 'reset'
  }>(),
  { variant: 'primary', loading: false, disabled: false, block: false, icon: '', type: 'button' },
)

const variants: Record<string, string> = {
  primary:
    'bg-primary text-on-primary border border-white/10 shadow-[0_1px_2px_rgba(0,102,254,0.2)] hover:bg-primary-hover active:bg-primary-active dark:shadow-[0_0_20px_rgba(0,102,254,0.35)] dark:hover:shadow-[0_0_25px_rgba(0,102,254,0.5)]',
  ghost:
    'bg-surface text-on-surface border border-hairline hover:border-hairline-hover hover:bg-surface-2',
  danger: 'bg-danger text-white border border-transparent hover:opacity-90',
}
</script>

<template>
  <button
    :type="type"
    :disabled="loading || disabled"
    class="inline-flex items-center justify-center gap-2 rounded-md px-4 py-2.5 text-sm font-medium transition-all duration-200 disabled:cursor-not-allowed disabled:opacity-60"
    :class="[variants[variant], { 'w-full': block }]"
  >
    <span
      v-if="loading"
      class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"
    />
    <slot />
    <i v-if="icon && !loading" :class="['bi', icon]" />
  </button>
</template>
