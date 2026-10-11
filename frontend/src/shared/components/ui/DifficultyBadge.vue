<script setup lang="ts">
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import { DIFFICULTY_LABEL, DIFFICULTY_TONE } from '@/shared/utils/memory'
import type { ProblemDifficulty } from 'types/memory'

/**
 * `rating` is the judge's own number (Codeforces, or the AtCoder Problems estimate). It rides inside
 * the same badge, after a hairline, so "Difícil" at 1800 and at 2700 no longer read the same.
 */
withDefaults(
  defineProps<{ difficulty: ProblemDifficulty; rating?: number | null; shape?: 'square' | 'pill' }>(),
  { rating: null, shape: 'square' },
)
</script>

<template>
  <BaseBadge :variant="DIFFICULTY_TONE[difficulty]" :shape="shape">
    {{ DIFFICULTY_LABEL[difficulty] }}
    <span
      v-if="rating !== null"
      class="tabular border-l border-current/30 pl-2 font-mono tracking-normal normal-case"
    >
      <span class="sr-only">rating</span>
      {{ rating }}
    </span>
  </BaseBadge>
</template>
