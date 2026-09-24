<script setup lang="ts">
withDefaults(defineProps<{ tier: number; long?: boolean }>(), { long: false })
</script>

<template>
  <span
    class="tabular inline-flex flex-none items-center justify-center rounded-sm border border-hairline bg-on-surface/5 px-2 py-0.5 font-mono text-xs font-semibold text-on-surface"
  >
    {{ long ? `Tier ${tier}` : `T${tier}` }}
  </span>
</template>
