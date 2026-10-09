<script setup lang="ts">
import { computed, ref } from 'vue'

import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import type { SegmentedOption } from '@/shared/components/ui/types'
import { DIFFICULTY_LABEL, PLATFORM_LABEL, openProblemLabel } from '@/shared/utils/memory'
import { orderForPractice } from '@/shared/utils/practice'
import { useAuthStore } from '@/features/auth/stores/authStore'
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

const auth = useAuthStore()

// A ladder for this user: their judges first, then easy to hard.
const ordered = computed(() => orderForPractice(props.problems, auth.user?.practice))

const visible = computed(() =>
  difficulty.value === ''
    ? ordered.value
    : ordered.value.filter((problem) => problem.difficulty === difficulty.value),
)

function setDifficulty(value: string | number | null) {
  difficulty.value = (value || '') as ProblemDifficulty | ''
}
</script>

<template>
  <section class="overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
    <header class="flex flex-wrap items-center justify-between gap-3 px-4 pt-4 pb-3">
      <h2 class="text-sm font-semibold">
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
      class="border-t border-hairline px-4 py-5 text-center text-xs text-on-surface-variant"
    >
      Este patrón aún no tiene problemas.
    </p>
    <p
      v-else-if="visible.length === 0"
      class="border-t border-hairline px-4 py-5 text-center text-xs text-on-surface-variant"
    >
      Ningún problema de esta dificultad.
    </p>
    <ul v-else>
      <li
        v-for="problem in visible"
        :key="problem.id"
        class="grid min-h-11 grid-cols-[1fr_auto_4.5rem] items-center gap-3 border-t border-hairline px-4 py-3 sm:min-h-0 sm:gap-4"
      >
        <span class="flex min-w-0 flex-col">
          <span class="truncate text-ui" :title="problem.problem_name">{{ problem.problem_name }}</span>
          <span v-if="problem.platform" class="text-xs text-on-surface-variant">
            {{ PLATFORM_LABEL[problem.platform] }}
          </span>
        </span>
        <DifficultyBadge
          v-if="problem.difficulty"
          :difficulty="problem.difficulty"
          :rating="problem.rating"
          shape="pill"
        />
        <span v-else class="text-xs text-on-surface-variant">—</span>
        <a
          v-if="problem.url"
          :href="problem.url"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-1 justify-self-end text-xs font-medium text-primary-accent hover:underline max-sm:touch-target"
          :aria-label="openProblemLabel(problem.problem_name, problem.platform)"
        >
          Abrir
          <i class="bi bi-box-arrow-up-right text-micro" aria-hidden="true" />
        </a>
        <span v-else class="justify-self-end text-xs text-on-surface-variant">—</span>
      </li>
    </ul>
  </section>
</template>
