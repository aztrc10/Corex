<script setup lang="ts">
withDefaults(
  defineProps<{
    title: string
    icon?: string
    description?: string
    /** `danger` tints the icon for dead ends such as a missing resource. */
    tone?: 'default' | 'danger'
  }>(),
  { icon: 'bi-inbox', description: '', tone: 'default' },
)
</script>

<template>
  <div
    class="state-in flex flex-col items-center gap-4 rounded-lg border border-hairline bg-surface px-6 py-13 text-center"
  >
    <span
      class="inline-flex h-12 w-12 items-center justify-center rounded-lg border"
      :class="
        tone === 'danger'
          ? 'border-danger/40 bg-danger/10 text-danger'
          : 'border-hairline bg-on-surface/5 text-primary'
      "
    >
      <i :class="['bi', icon, 'text-xl']" aria-hidden="true" />
    </span>
    <div>
      <h2 class="text-base font-semibold">{{ title }}</h2>
      <p v-if="description" class="mx-auto mt-2 max-w-[27rem] text-ui text-on-surface-variant">
        {{ description }}
      </p>
    </div>
    <slot />
  </div>
</template>
