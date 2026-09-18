<script setup lang="ts">
withDefaults(
  defineProps<{
    variant?: 'surface' | 'glass'
    padded?: boolean
  }>(),
  { variant: 'surface', padded: true },
)
</script>

<template>
  <div
    class="flex flex-col overflow-hidden rounded-lg"
    :class="variant === 'glass' ? 'glass-panel' : 'border border-hairline bg-surface'"
  >
    <div v-if="$slots.header" class="border-b border-hairline px-5 py-4">
      <slot name="header" />
    </div>
    <!-- Grows when the card is stretched, so the footer stays at the bottom. -->
    <div class="flex-1" :class="padded ? 'p-5' : ''">
      <slot />
    </div>
    <div
      v-if="$slots.footer"
      class="border-t border-hairline px-5 py-3"
      :class="variant === 'glass' ? 'glass-well border-x-0 border-b-0' : 'bg-surface-2'"
    >
      <slot name="footer" />
    </div>
  </div>
</template>
