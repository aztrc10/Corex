<script setup lang="ts">
withDefaults(
  defineProps<{
    padded?: boolean
    /** The screen's featured card: a soft brand-blue light at its top. One per screen at most. */
    spotlight?: boolean
  }>(),
  { padded: true, spotlight: false },
)
</script>

<template>
  <div
    class="flex flex-col overflow-hidden rounded-lg border border-hairline bg-surface"
    :class="spotlight ? 'card-spotlight' : 'card-depth'"
  >
    <div v-if="$slots.header" class="border-b border-hairline px-5 py-4">
      <slot name="header" />
    </div>
    <!-- Grows when the card is stretched, so the footer stays at the bottom. -->
    <div class="flex-1" :class="padded ? 'p-5' : ''">
      <slot />
    </div>
    <div v-if="$slots.footer" class="border-t border-hairline bg-surface-2 px-5 py-3">
      <slot name="footer" />
    </div>
  </div>
</template>
