<script setup lang="ts">
import { ref } from 'vue'

withDefaults(
  defineProps<{
    title: string
    icon?: string
    tone?: 'info' | 'success' | 'danger'
  }>(),
  { icon: '', tone: 'info' },
)
defineSlots<{ default?: () => unknown }>()

const tones: Record<string, string> = {
  info: 'bg-telemetry-cyan/12 text-telemetry-cyan',
  success: 'bg-success/12 text-success',
  danger: 'bg-danger/12 text-danger',
}

const heading = ref<HTMLElement | null>(null)
defineExpose({ focus: () => heading.value?.focus({ preventScroll: true }) })
</script>

<template>
  <div class="flex flex-col gap-4">
    <span
      v-if="icon"
      class="grid size-12 place-items-center rounded-xl text-[22px]"
      :class="tones[tone]"
      aria-hidden="true"
      ><i :class="['bi', icon]"
    /></span>
    <div class="flex flex-col gap-2">
      <h1
        ref="heading"
        tabindex="-1"
        class="text-[28px] leading-[1.15] font-semibold tracking-[-0.02em] text-on-surface outline-none dark:text-white"
      >
        {{ title }}
      </h1>
      <p v-if="$slots.default" class="text-sm leading-relaxed text-on-surface-variant">
        <slot />
      </p>
    </div>
  </div>
</template>
