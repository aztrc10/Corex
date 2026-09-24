<script setup lang="ts">
withDefaults(
  defineProps<{
    /** Share of the tier already solid or growing, 0–100. */
    value: number
    /** A tier the viewer is not on reads in the neutral hairline instead of the primary. */
    active?: boolean
  }>(),
  { active: true },
)
</script>

<template>
  <span
    class="relative block h-0.75 overflow-hidden rounded-xs bg-on-surface/10"
    aria-hidden="true"
  >
    <span
      class="absolute inset-y-0 left-0 rounded-xs transition-[width] duration-300 ease-out"
      :class="active ? 'bg-primary' : 'bg-hairline-hover'"
      :style="{ width: `${value}%` }"
    />
  </span>
</template>
