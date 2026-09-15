<script setup lang="ts">
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import { DIFFICULTY_LABEL } from '@/shared/utils/memory'
import type { ProblemDifficulty } from 'types/memory'

withDefaults(defineProps<{ difficulty: ProblemDifficulty; shape?: 'square' | 'pill' }>(), {
  shape: 'square',
})

const VARIANT = { easy: 'success', medium: 'warning', hard: 'danger' } as const
</script>

<template>
  <BaseBadge :variant="VARIANT[difficulty]" :shape="shape">
    {{ DIFFICULTY_LABEL[difficulty] }}
  </BaseBadge>
</template>
