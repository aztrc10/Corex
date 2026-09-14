<script setup lang="ts">
import BaseCard from '@/shared/components/ui/BaseCard.vue'

withDefaults(
  defineProps<{
    label: string
    value: number | string
    icon?: string
  }>(),
  { icon: '' },
)
</script>

<template>
  <BaseCard>
    <div class="flex flex-col gap-3.5">
      <div class="flex items-center justify-between gap-3">
        <span class="field-label">{{ label }}</span>
        <i
          v-if="icon"
          :class="['bi', icon, 'text-[0.8125rem] text-on-surface-variant/70']"
          aria-hidden="true"
        />
      </div>
      <span
        class="tabular font-mono text-[2.5rem] font-semibold leading-none tracking-tight text-telemetry-cyan"
      >
        {{ value }}
      </span>
    </div>
  </BaseCard>
</template>
