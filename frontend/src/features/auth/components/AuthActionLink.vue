<script setup lang="ts">
import { RouterLink, type RouteLocationRaw } from 'vue-router'

/**
 * A navigation that reads as the screen's main action, sized like `BaseButton size="lg"`.
 * `to` stays in the app; `href` leaves it in a new tab.
 */
withDefaults(
  defineProps<{ to?: RouteLocationRaw; href?: string; variant?: 'primary' | 'secondary' }>(),
  { to: undefined, href: undefined, variant: 'primary' },
)
</script>

<template>
  <component
    :is="href ? 'a' : RouterLink"
    v-bind="href ? { href, target: '_blank', rel: 'noopener noreferrer' } : { to }"
    class="focus-ring flex h-11 items-center justify-center gap-2 rounded-lg text-sm transition-[background-color,scale] duration-150 ease-out active:scale-[0.96] motion-reduce:active:scale-100"
    :class="
      variant === 'primary'
        ? 'bg-primary font-semibold text-on-primary shadow-[0_8px_24px_-8px_rgba(0,102,254,0.6)] hover:bg-primary-hover'
        : 'border border-hairline-hover bg-field font-medium text-on-surface hover:bg-field-hover'
    "
  >
    <slot />
  </component>
</template>
