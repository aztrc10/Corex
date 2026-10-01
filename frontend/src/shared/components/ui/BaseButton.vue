<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    variant?: 'primary' | 'secondary' | 'ghost' | 'danger'
    /** Recolours icon and text only; keeps the variant's surface. */
    tone?: 'default' | 'danger'
    /** `lg` is the 44px auth-screen control; as `iconOnly` it becomes a 40px circle. */
    size?: 'sm' | 'md' | 'lg'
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
    'bg-primary text-on-primary border border-white/10 hover:bg-primary-hover active:bg-primary-active',
  secondary: 'bg-field text-on-surface border border-hairline-hover hover:bg-field-hover',
  ghost:
    'bg-surface text-on-surface border border-hairline hover:border-hairline-hover hover:bg-surface-2',
  danger: 'bg-danger text-on-danger border border-transparent hover:opacity-90',
}

const appShadow =
  'shadow-[0_1px_2px_rgba(0,102,254,0.2)] dark:shadow-[0_0_20px_rgba(0,102,254,0.35)] dark:hover:shadow-[0_0_25px_rgba(0,102,254,0.5)]'
const primaryShadows: Record<string, string> = {
  sm: appShadow,
  md: appShadow,
  lg: 'shadow-[0_8px_24px_-8px_rgba(0,102,254,0.6)]',
}

// Phones get a 44px-tall control; from sm up the denser desktop sizing takes over.
const sizes: Record<string, string> = {
  md: 'min-h-11 rounded-md px-4 py-2 text-sm sm:min-h-10',
  sm: 'min-h-11 rounded-md px-3 py-2 text-xs sm:min-h-0',
  lg: 'h-11 rounded-lg px-4 text-sm',
}

const iconOnlySizes: Record<string, string> = {
  md: 'h-11 w-11 rounded-md text-sm sm:h-8 sm:w-8 sm:text-xs',
  sm: 'h-11 w-11 rounded-md text-xs sm:h-7 sm:w-7 sm:text-micro',
  lg: 'touch-target size-10 rounded-full text-base',
}

const classes = computed(() => [
  variants[props.variant],
  props.variant === 'primary' ? primaryShadows[props.size] : '',
  props.iconOnly ? iconOnlySizes[props.size] : sizes[props.size],
  props.variant === 'primary' && props.size === 'lg' ? 'font-semibold' : 'font-medium',
  props.tone === 'danger' ? 'text-danger' : '',
  { 'w-full': props.block },
])
</script>

<template>
  <button
    :type="type"
    :disabled="loading || disabled"
    :aria-label="iconOnly ? label : undefined"
    :title="iconOnly ? label : undefined"
    class="focus-ring inline-flex shrink-0 items-center justify-center gap-2 transition-[background-color,border-color,color,box-shadow,opacity,scale] duration-150 ease-out enabled:active:scale-[0.96] disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:active:scale-100"
    :class="classes"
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
