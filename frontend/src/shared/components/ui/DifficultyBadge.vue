<script setup lang="ts">
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'

type ProblemDifficulty = 'easy' | 'medium' | 'hard'

withDefaults(defineProps<{ difficulty: ProblemDifficulty; shape?: 'square' | 'pill' }>(), {
  shape: 'square',
})

const DIFFICULTY = {
  easy: { label: 'Fácil', variant: 'success' },
  medium: { label: 'Media', variant: 'warning' },
  hard: { label: 'Difícil', variant: 'danger' },
} as const
</script>

<template>
  <BaseBadge :variant="DIFFICULTY[difficulty].variant" :shape="shape">
    {{ DIFFICULTY[difficulty].label }}
  </BaseBadge>
</template>
