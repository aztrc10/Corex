<script setup lang="ts"></script>

<template>
  <div
    class="flex flex-wrap items-end gap-3 rounded-lg border border-hairline bg-surface px-4 py-3.5"
  >
    <slot />
    <p v-if="$slots.meta" class="ml-auto self-center text-[0.6875rem] text-on-surface-variant">
      <slot name="meta" />
    </p>
  </div>
</template>
