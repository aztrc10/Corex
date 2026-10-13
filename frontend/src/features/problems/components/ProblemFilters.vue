<script setup lang="ts">
import { computed } from 'vue'

import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'
import BaseSearchField from '@/shared/components/data/BaseSearchField.vue'
import type { ActiveFilter } from '@/shared/components/data/types'
import BaseSelect from '@/shared/components/ui/BaseSelect.vue'
import type { SelectOption } from '@/shared/components/ui/types'
import { DIFFICULTY_LABEL, PLATFORM_LABEL } from '@/shared/utils/memory'
import type { ProblemFilters } from '@/features/problems/types/problems'
import type { PatternSummary, ProblemDifficulty, ProblemPlatform } from 'types/memory'

const props = defineProps<{
  filters: ProblemFilters
  patternOptions: PatternSummary[]
}>()

const emit = defineEmits<{ update: [partial: Partial<ProblemFilters>]; clear: [] }>()

const PLATFORM_OPTIONS: SelectOption[] = (Object.keys(PLATFORM_LABEL) as ProblemPlatform[]).map(
  (value) => ({ value, label: PLATFORM_LABEL[value] }),
)

const DIFFICULTY_OPTIONS: SelectOption[] = (
  Object.keys(DIFFICULTY_LABEL) as ProblemDifficulty[]
).map((value) => ({ value, label: DIFFICULTY_LABEL[value] }))

const patternSelectOptions = computed<SelectOption[]>(() =>
  props.patternOptions.map((pattern) => ({
    value: pattern.slug,
    label: `T${pattern.tier} · ${pattern.pattern_name}`,
  })),
)

type FilterKey = 'problem_name' | 'platform' | 'difficulty' | 'pattern'

const CLEARED: Record<FilterKey, Partial<ProblemFilters>> = {
  problem_name: { problem_name: '' },
  platform: { platform: '' },
  difficulty: { difficulty: '' },
  pattern: { pattern: '' },
}

const active = computed(() => {
  const { problem_name, platform, difficulty, pattern } = props.filters
  const list: ActiveFilter<FilterKey>[] = []
  if (problem_name) list.push({ key: 'problem_name', label: `“${problem_name}”` })
  if (platform) list.push({ key: 'platform', label: PLATFORM_LABEL[platform] })
  if (difficulty) list.push({ key: 'difficulty', label: DIFFICULTY_LABEL[difficulty] })
  if (pattern) {
    const name = props.patternOptions.find((option) => option.slug === pattern)?.pattern_name
    list.push({ key: 'pattern', label: name ?? pattern })
  }

  return list
})
</script>

<template>
  <BaseFilterBar
    id="problem-filters"
    collapsible
    :active="active"
    @remove="emit('update', CLEARED[$event])"
    @clear="emit('clear')"
  >
    <div class="w-full sm:w-56">
      <BaseSearchField
        id="problems-search"
        label="Buscar"
        placeholder="Buscar problema"
        :model-value="filters.problem_name"
        @update:model-value="emit('update', { problem_name: $event })"
      />
    </div>
    <div class="w-full sm:w-40">
      <BaseSelect
        id="problems-platform"
        label="Plataforma"
        placeholder="Todas"
        :options="PLATFORM_OPTIONS"
        :model-value="filters.platform"
        @update:model-value="emit('update', { platform: $event as ProblemPlatform | '' })"
      />
    </div>
    <div class="w-full sm:w-36">
      <BaseSelect
        id="problems-difficulty"
        label="Dificultad"
        placeholder="Todas"
        :options="DIFFICULTY_OPTIONS"
        :model-value="filters.difficulty"
        @update:model-value="emit('update', { difficulty: $event as ProblemDifficulty | '' })"
      />
    </div>
    <div class="w-full sm:w-56">
      <BaseSelect
        id="problems-pattern"
        label="Patrón"
        placeholder="Todos"
        :options="patternSelectOptions"
        :model-value="filters.pattern"
        @update:model-value="emit('update', { pattern: $event })"
      />
    </div>
  </BaseFilterBar>
</template>
