<script setup lang="ts">
withDefaults(
  defineProps<{
    variant?: 'neutral' | 'primary' | 'danger' | 'success' | 'warning'
    shape?: 'square' | 'pill'
    icon?: string
    dot?: boolean
    mono?: boolean
  }>(),
  { variant: 'neutral', shape: 'square', icon: '', dot: false, mono: false },
)

const variants: Record<string, string> = {
  neutral: 'border-hairline bg-on-surface/5 text-on-surface-variant',
  primary: 'border-primary/30 bg-primary/10 text-primary-accent',
  danger: 'border-danger/40 bg-danger/10 text-danger',
  success: 'border-success/40 bg-success/10 text-success',
  warning: 'border-warning/40 bg-warning/10 text-warning',
}

const dots: Record<string, string> = {
  neutral: 'bg-on-surface-variant',
  primary: 'bg-telemetry-cyan',
  danger: 'bg-danger',
  success: 'bg-success',
  warning: 'bg-warning',
}
</script>

<template>
  <span
    class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap border px-2 py-1 text-[0.625rem] font-semibold uppercase tracking-[0.06em]"
    :class="[
      variants[variant],
      shape === 'pill' ? 'rounded-full px-2.5' : 'rounded-md',
      mono ? 'tabular font-mono' : '',
    ]"
  >
    <span v-if="dot" class="h-1.5 w-1.5 shrink-0 rounded-full" :class="dots[variant]" />
    <i v-if="icon" :class="['bi', icon]" aria-hidden="true" />
    <slot />
  </span>
</template>
