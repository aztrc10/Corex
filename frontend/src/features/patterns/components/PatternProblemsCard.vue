<script setup lang="ts">
import { computed, ref } from 'vue'

import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import type { SegmentedOption } from '@/shared/components/ui/types'
import { DIFFICULTY_LABEL } from '@/shared/utils/memory'
import type { PatternProblem } from '@/features/patterns/types/patterns'
import type { ProblemDifficulty } from 'types/memory'

const props = defineProps<{ problems: PatternProblem[] }>()

const difficulty = ref<ProblemDifficulty | ''>('')

const OPTIONS: SegmentedOption[] = [
  { value: '', label: 'Todas' },
  ...(Object.keys(DIFFICULTY_LABEL) as ProblemDifficulty[]).map((value) => ({
    value,
    label: DIFFICULTY_LABEL[value],
  })),
]

const visible = computed(() =>
  difficulty.value === ''
    ? props.problems
    : props.problems.filter((problem) => problem.difficulty === difficulty.value),
)

function setDifficulty(value: string | number | null) {
  difficulty.value = (value || '') as ProblemDifficulty | ''
}
</script>

<template>
  <section class="overflow-hidden rounded-[0.625rem] border border-hairline bg-surface">
    <header class="flex flex-wrap items-center justify-between gap-3 px-4.5 pt-3.75 pb-3">
      <h2 class="text-[0.84375rem] font-semibold">
        Problemas asociados
        <span class="tabular ml-1 font-mono text-xs font-medium text-on-surface-variant">
          {{ problems.length }}
        </span>
      </h2>
      <div v-if="problems.length > 0" class="w-full sm:w-auto">
        <BaseSegmented
          label="Dificultad"
          :options="OPTIONS"
          :model-value="difficulty"
          @update:model-value="setDifficulty"
        />
      </div>
    </header>

    <p
      v-if="problems.length === 0"
      class="border-t border-hairline px-4.5 py-5 text-center text-xs text-on-surface-variant"
    >
      Este patrón aún no tiene problemas.
    </p>
    <p
      v-else-if="visible.length === 0"
      class="border-t border-hairline px-4.5 py-5 text-center text-xs text-on-surface-variant"
    >
      Ningún problema de esta dificultad.
    </p>
    <ul v-else>
      <li
        v-for="problem in visible"
        :key="problem.id"
        class="grid min-h-11 grid-cols-[1fr_auto_4.5rem] items-center gap-2.5 border-t border-hairline px-4.5 py-2.75 sm:min-h-0 sm:gap-3.5"
      >
        <span class="min-w-0 truncate text-[0.8125rem]">{{ problem.problem_name }}</span>
        <DifficultyBadge v-if="problem.difficulty" :difficulty="problem.difficulty" shape="pill" />
        <span v-else class="text-xs text-on-surface-variant">—</span>
        <a
          v-if="problem.url"
          :href="problem.url"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-1.25 justify-self-end text-[0.71875rem] font-medium text-primary-accent hover:underline"
          :aria-label="`Abrir ${problem.problem_name} en LeetCode`"
        >
          Abrir
          <i class="bi bi-box-arrow-up-right text-[0.5625rem]" aria-hidden="true" />
        </a>
        <span v-else class="justify-self-end text-[0.71875rem] text-on-surface-variant">—</span>
      </li>
    </ul>
  </section>
</template>
