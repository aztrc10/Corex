<script setup lang="ts">
import { onMounted, ref } from 'vue'

import AuthScreenHeader from '@/features/auth/components/AuthScreenHeader.vue'

withDefaults(
  defineProps<{
    title: string
    description?: string
    icon: string
    variant?: 'info' | 'success' | 'danger'
  }>(),
  { description: '', variant: 'info' },
)

// The screen replaced the one the visitor acted on, so move focus to its heading.
const header = ref<InstanceType<typeof AuthScreenHeader> | null>(null)
onMounted(() => header.value?.focus())
</script>

<template>
  <section
    class="flex flex-col gap-6"
    :role="variant === 'danger' ? 'alert' : 'status'"
    :aria-live="variant === 'danger' ? 'assertive' : 'polite'"
  >
    <AuthScreenHeader ref="header" :title="title" :icon="icon" :tone="variant">
      <slot name="description">{{ description }}</slot>
    </AuthScreenHeader>
    <div v-if="$slots.default" class="flex flex-col gap-4">
      <slot />
    </div>
  </section>
</template>
