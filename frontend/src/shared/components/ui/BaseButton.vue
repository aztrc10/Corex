<script setup lang="ts">
withDefaults(
  defineProps<{
    variant?: 'primary' | 'ghost' | 'danger'
    /** Recolours icon and text only; keeps the variant's surface. */
    tone?: 'default' | 'danger'
    size?: 'sm' | 'md'
    loading?: boolean
    disabled?: boolean
    block?: boolean
    icon?: string
    iconPosition?: 'leading' | 'trailing'
    /** Renders a square control with no text. `label` becomes its accessible name. */
    iconOnly?: boolean
    label?: string
    type?: 'button' | 'submit' | 'reset'
  }>(),
  {
    variant: 'primary',
    tone: 'default',
    size: 'md',
    loading: false,
    disabled: false,
    block: false,
    icon: '',
    iconPosition: 'trailing',
    iconOnly: false,
    label: '',
    type: 'button',
  },
)

const variants: Record<string, string> = {
  primary:
    'bg-primary text-on-primary border border-white/10 shadow-[0_1px_2px_rgba(0,102,254,0.2)] hover:bg-primary-hover active:bg-primary-active dark:shadow-[0_0_20px_rgba(0,102,254,0.35)] dark:hover:shadow-[0_0_25px_rgba(0,102,254,0.5)]',
  ghost:
    'bg-surface text-on-surface border border-hairline hover:border-hairline-hover hover:bg-surface-2',
  danger: 'bg-danger text-on-danger border border-transparent hover:opacity-90',
}

// Phones get a 44px-tall control; from sm up the denser desktop sizing takes over.
const sizes: Record<string, string> = {
  md: 'px-4 py-3 text-sm sm:py-2.5',
  sm: 'px-3.5 py-2.5 text-xs sm:py-2',
}

const iconOnlySizes: Record<string, string> = {
  md: 'h-11 w-11 text-sm sm:h-7.5 sm:w-7.5 sm:text-xs',
  sm: 'h-10 w-10 text-xs sm:h-7 sm:w-7 sm:text-[0.625rem]',
}
</script>

<template>
  <button
    :type="type"
    :disabled="loading || disabled"
    :aria-label="iconOnly ? label : undefined"
    :title="iconOnly ? label : undefined"
    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-md font-medium transition-all duration-200 disabled:cursor-not-allowed disabled:opacity-60"
    :class="[
      variants[variant],
      iconOnly ? iconOnlySizes[size] : sizes[size],
      tone === 'danger' ? 'text-danger' : '',
      { 'w-full': block },
    ]"
  >
    <span
      v-if="loading"
      class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent motion-reduce:animate-none"
    />
    <i
      v-else-if="icon && (iconOnly || iconPosition === 'leading')"
      :class="['bi', icon]"
      aria-hidden="true"
    />
    <slot />
    <i
      v-if="icon && !loading && !iconOnly && iconPosition === 'trailing'"
      :class="['bi', icon]"
      aria-hidden="true"
    />
  </button>
</template>
