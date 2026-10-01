<script setup lang="ts">
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import type { ProblemSource } from 'types/memory'

/** Marks a problem that is not in the catalog; catalog problems render nothing. */
withDefaults(defineProps<{ source: ProblemSource; shape?: 'square' | 'pill' }>(), {
  shape: 'pill',
})
</script>

<template>
  <BaseBadge v-if="source !== 'catalog'" variant="neutral" :shape="shape" icon="bi-globe2">
    Fuera del catálogo
  </BaseBadge>
</template>
