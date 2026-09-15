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
    class="flex flex-col items-center gap-3.5 rounded-lg border border-hairline bg-surface px-6 py-13 text-center"
  >
    <span
      class="inline-flex h-11.5 w-11.5 items-center justify-center rounded-lg border"
      :class="
        tone === 'danger'
          ? 'border-danger/40 bg-danger/10 text-danger'
          : 'border-hairline bg-on-surface/5 text-primary'
      "
    >
      <i :class="['bi', icon, 'text-lg']" aria-hidden="true" />
    </span>
    <div>
      <h2 class="text-base font-semibold">{{ title }}</h2>
      <p
        v-if="description"
        class="mx-auto mt-1.5 max-w-[27rem] text-[0.8125rem] text-on-surface-variant"
      >
        {{ description }}
      </p>
    </div>
    <slot />
  </div>
</template>
