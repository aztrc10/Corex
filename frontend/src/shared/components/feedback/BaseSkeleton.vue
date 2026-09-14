<script setup lang="ts">
withDefaults(
  defineProps<{
    width?: string
    height?: string
    rounded?: 'sm' | 'md'
    intensity?: 'soft' | 'strong'
  }>(),
  { width: '100%', height: '0.5rem', rounded: 'sm', intensity: 'soft' },
)
</script>

<template>
  <div
    aria-hidden="true"
    class="animate-pulse motion-reduce:animate-none"
    :class="[
      rounded === 'md' ? 'rounded-md' : 'rounded-sm',
      intensity === 'strong' ? 'bg-on-surface/10' : 'bg-on-surface/5',
    ]"
    :style="{ width, height }"
  />
</template>
