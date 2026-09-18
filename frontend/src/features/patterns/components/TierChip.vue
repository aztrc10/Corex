<script setup lang="ts">
withDefaults(defineProps<{ tier: number; long?: boolean }>(), { long: false })
</script>

<template>
  <span
    class="tabular inline-flex flex-none items-center justify-center rounded-[0.3125rem] border border-hairline bg-on-surface/5 px-1.5 py-0.5 font-mono text-[0.65625rem] font-semibold text-on-surface"
  >
    {{ long ? `Tier ${tier}` : `T${tier}` }}
  </span>
</template>
