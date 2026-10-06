<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, type RouteLocationRaw } from 'vue-router'

const props = withDefaults(
  defineProps<{
    /** `quiet` drops the border and the surface, for controls that sit on a bar (the header). */
    variant?: 'primary' | 'secondary' | 'ghost' | 'quiet' | 'danger'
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
    /** Navigates instead of acting: renders a real link, so it opens in a new tab and reads as one. */
    to?: RouteLocationRaw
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
    to: undefined,
  },
)

const variants: Record<string, string> = {
  primary:
    'bg-primary text-on-primary border border-white/10 hover:bg-primary-hover active:bg-primary-active',
  secondary: 'bg-field text-on-surface border border-hairline-hover hover:bg-field-hover',
  ghost:
    'bg-surface text-on-surface border border-hairline hover:border-hairline-hover hover:bg-surface-2',
  quiet:
    'bg-transparent text-on-surface-variant border border-transparent hover:bg-on-surface/5 hover:text-on-surface',
  danger: 'bg-danger text-on-danger border border-transparent hover:opacity-90',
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
  props.iconOnly ? iconOnlySizes[props.size] : sizes[props.size],
  props.variant === 'primary' && props.size === 'lg' ? 'font-semibold' : 'font-medium',
  props.tone === 'danger' ? 'text-danger' : '',
  { 'w-full': props.block },
  // A link has no :enabled state, so its press scale is not gated on it.
  props.to ? 'active:scale-[0.96]' : 'enabled:active:scale-[0.96]',
])
</script>

<template>
  <component
    :is="to ? RouterLink : 'button'"
    :to="to"
    :type="to ? undefined : type"
    :disabled="to ? undefined : loading || disabled"
    :aria-label="iconOnly ? label : undefined"
    :title="iconOnly ? label : undefined"
    class="focus-ring inline-flex shrink-0 items-center justify-center gap-2 transition-[background-color,border-color,color,opacity,scale] duration-150 ease-out disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:active:scale-100"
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
  </component>
</template>
