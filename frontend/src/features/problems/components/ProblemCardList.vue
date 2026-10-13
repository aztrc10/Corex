<script setup lang="ts">
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import type { CatalogProblem } from '@/features/problems/types/problems'
import { reportProblemRoute } from '@/features/problems/utils/routes'

defineProps<{ problems: CatalogProblem[] }>()
</script>

<template>
  <ul class="flex flex-col gap-3" aria-label="Catálogo de problemas">
    <li
      v-for="problem in problems"
      :key="problem.id"
      class="flex flex-col gap-3 rounded-lg border border-hairline bg-surface card-depth px-3 py-3"
    >
      <RouterLink
        :to="{ name: 'problems.show', params: { problem: problem.slug } }"
        class="flex items-center gap-2"
      >
        <span class="min-w-0 line-clamp-2 text-sm font-semibold break-words">{{
          problem.problem_name
        }}</span>
        <i
          class="bi bi-chevron-right ml-auto text-micro text-on-surface-variant"
          aria-hidden="true"
        />
      </RouterLink>

      <span class="flex flex-wrap items-center gap-2 text-xs text-on-surface-variant">
        <span v-if="problem.platform">{{ PLATFORM_LABEL[problem.platform] }}</span>
        <DifficultyBadge
          v-if="problem.difficulty"
          :difficulty="problem.difficulty"
          :rating="problem.rating"
          shape="pill"
        />
      </span>

      <span v-if="problem.patterns.length" class="flex flex-wrap items-center gap-2">
        <span
          v-for="pattern in problem.patterns"
          :key="pattern.id"
          class="inline-flex items-center gap-1 text-xs text-on-surface-variant"
        >
          <TierChip :tier="pattern.tier" />
          {{ pattern.pattern_name }}
        </span>
      </span>

      <RouterLink
        :to="reportProblemRoute(problem.slug)"
        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md border border-hairline text-ui font-medium text-primary-accent transition hover:border-hairline-hover active:bg-surface-2"
      >
        <i class="bi bi-plus-lg text-xs" aria-hidden="true" />
        Registrar intento
      </RouterLink>
    </li>
  </ul>
</template>
