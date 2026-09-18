<script setup lang="ts">
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import { DIFFICULTY_LABEL, DIFFICULTY_TONE } from '@/shared/utils/memory'
import type { ProblemDifficulty } from 'types/memory'

withDefaults(defineProps<{ difficulty: ProblemDifficulty; shape?: 'square' | 'pill' }>(), {
  shape: 'square',
})
</script>

<template>
  <BaseBadge :variant="DIFFICULTY_TONE[difficulty]" :shape="shape">
    {{ DIFFICULTY_LABEL[difficulty] }}
  </BaseBadge>
</template>
