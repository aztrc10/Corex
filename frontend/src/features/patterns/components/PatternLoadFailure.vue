<script setup lang="ts">
import { useRouter } from 'vue-router'

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'

defineProps<{
  notFound: boolean
  /** Headline of the load error; the missing pattern has its own. */
  title: string
  description: string
}>()

defineEmits<{ retry: [] }>()

const router = useRouter()
</script>

<template>
  <BaseEmptyState
    v-if="notFound"
    icon="bi-diagram-3"
    tone="danger"
    title="Este patrón no existe"
    description="El patrón solicitado no existe o cambió de nombre."
  >
    <BaseButton
      variant="ghost"
      icon="bi-arrow-left"
      icon-position="leading"
      @click="router.push({ name: 'patterns' })"
    >
      Volver a Patrones
    </BaseButton>
  </BaseEmptyState>

  <BaseEmptyState
    v-else
    icon="bi-exclamation-triangle"
    tone="danger"
    :title="title"
    :description="description"
  >
    <BaseButton
      variant="ghost"
      size="sm"
      icon="bi-arrow-clockwise"
      icon-position="leading"
      @click="$emit('retry')"
    >
      Reintentar
    </BaseButton>
  </BaseEmptyState>
</template>
