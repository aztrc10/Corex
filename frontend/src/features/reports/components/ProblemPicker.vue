<script setup lang="ts">
import { computed, ref } from 'vue';

import BasePagination from '@/shared/components/data/BasePagination.vue';
import BaseSearchField from '@/shared/components/data/BaseSearchField.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseSelect from '@/shared/components/ui/BaseSelect.vue';
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue';
import type { SelectOption } from '@/shared/components/ui/types';
import { plural } from '@/shared/utils/format';
import { DIFFICULTY_LABEL, PLATFORM_LABEL } from '@/shared/utils/memory';
import type { ProblemOption, ProblemPickerFilters } from '@/features/reports/types/reports';
import type { PaginationMeta } from 'types/api';
import type { PatternSummary, ProblemDifficulty, ProblemPlatform } from 'types/memory';

const props = withDefaults(
  defineProps<{
    problems: ProblemOption[];
    meta: PaginationMeta | null;
    filters: ProblemPickerFilters;
    patternOptions: PatternSummary[];
    /** Set when the pattern is already settled: the list is narrowed to it upstream. */
    lockedPattern?: PatternSummary | null;
    status: 'idle' | 'loading' | 'ok' | 'error';
    selectedId: number | null;
    error?: string;
  }>(),
  { lockedPattern: null, error: '' },
);

const emit = defineEmits<{
  select: [problem: ProblemOption];
  search: [filters: Partial<ProblemPickerFilters>];
  /** The problem is not in the catalog: report it by its link or its name instead. */
  outside: [];
}>();

/** The list, which a new page brings back into view. */
const list = ref<HTMLElement | null>(null);

const difficultyOptions: SelectOption[] = (
  Object.keys(DIFFICULTY_LABEL) as ProblemDifficulty[]
).map((value) => ({ value, label: DIFFICULTY_LABEL[value] }));

const platformOptions: SelectOption[] = (Object.keys(PLATFORM_LABEL) as ProblemPlatform[]).map(
  (value) => ({ value, label: PLATFORM_LABEL[value] }),
);

const patternSelectOptions = computed<SelectOption[]>(() =>
  props.patternOptions.map((pattern) => ({
    value: pattern.slug,
    label: `T${pattern.tier} · ${pattern.pattern_name}`,
  })),
);

const isFiltered = computed(() =>
  Boolean(
    props.filters.problem_name ||
    props.filters.platform ||
    props.filters.difficulty ||
    props.filters.pattern,
  ),
);

/**
 * A settled pattern is already on screen above the list, so repeating its chip on every row is
 * noise. Any *other* pattern a problem belongs to is still worth saying.
 */
function chipsFor(problem: ProblemOption): PatternSummary[] {
  const locked = props.lockedPattern;

  return locked ? problem.patterns.filter((option) => option.id !== locked.id) : problem.patterns;
}

const countCaption = computed(() => {
  const total = props.meta?.total ?? 0;
  const noun = plural(total, 'problema', 'problemas');

  return isFiltered.value
    ? `${noun} ${plural(total, 'coincide', 'coinciden')}`
    : `${noun} en catálogo`;
});
</script>

<template>
  <section
    class="overflow-hidden rounded-lg border border-hairline bg-surface card-depth"
    aria-labelledby="problem-step"
  >
    <header class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 px-4 pt-4">
      <h2 id="problem-step" class="flex items-baseline gap-2 text-sm font-semibold">
        <span class="tabular font-mono text-xs text-on-surface-variant">01</span>
        Elige el problema
      </h2>
      <span v-if="meta" class="text-xs text-on-surface-variant">
        <span class="tabular font-mono">{{ meta.total }}</span> {{ countCaption }}
      </span>
    </header>

    <div
      class="grid grid-cols-1 gap-3 px-4 pt-3"
      :class="lockedPattern ? 'sm:grid-cols-2' : 'sm:grid-cols-3'"
    >
      <div class="min-w-0 sm:col-span-full">
        <BaseSearchField
          id="report-problem-search"
          label="Buscar problema"
          placeholder="Buscar por nombre del problema"
          :model-value="filters.problem_name"
          @update:model-value="emit('search', { problem_name: $event })"
        />
      </div>
      <div class="min-w-0">
        <BaseSelect
          id="report-problem-platform"
          label="Plataforma"
          placeholder="Todas"
          :options="platformOptions"
          :model-value="filters.platform"
          @update:model-value="emit('search', { platform: $event as ProblemPlatform | '' })"
        />
      </div>
      <div class="min-w-0">
        <BaseSelect
          id="report-problem-difficulty"
          label="Dificultad"
          placeholder="Todas"
          :options="difficultyOptions"
          :model-value="filters.difficulty"
          @update:model-value="emit('search', { difficulty: $event as ProblemDifficulty | '' })"
        />
      </div>
      <div v-if="!lockedPattern" class="min-w-0">
        <BaseSelect
          id="report-problem-pattern"
          label="Patrón"
          placeholder="Todos"
          :options="patternSelectOptions"
          :model-value="filters.pattern"
          @update:model-value="emit('search', { pattern: $event })"
        />
      </div>
    </div>
    <p v-if="error" class="px-4 pt-2 text-xs text-danger">{{ error }}</p>

    <div
      ref="list"
      tabindex="-1"
      class="mt-3 scroll-mt-header border-t border-hairline outline-none"
    >
      <p
        v-if="status === 'loading' && problems.length === 0"
        role="status"
        class="loading-in px-4 py-6 text-center text-xs text-on-surface-variant"
      >
        Buscando problemas…
      </p>
      <div v-else-if="status === 'error'" class="flex flex-col items-center gap-3 px-4 py-6">
        <p class="text-xs text-on-surface-variant">No pudimos cargar el catálogo.</p>
        <BaseButton
          variant="ghost"
          size="sm"
          icon="bi-arrow-clockwise"
          icon-position="leading"
          @click="emit('search', {})"
        >
          Reintentar
        </BaseButton>
      </div>
      <!-- The footer below is the way out when nothing matches. -->
      <p
        v-else-if="problems.length === 0"
        class="px-4 py-6 text-center text-xs text-on-surface-variant"
      >
        Ningún problema coincide con la búsqueda.
      </p>
      <ul
        v-else
        :aria-busy="status === 'loading'"
        :class="status === 'loading' ? 'opacity-60 transition-opacity' : ''"
      >
        <li
          v-for="problem in problems"
          :key="problem.id"
          class="border-b border-hairline last:border-b-0"
        >
          <button
            type="button"
            :aria-pressed="problem.id === selectedId"
            class="flex w-full flex-col items-start gap-2 px-4 py-3 text-left transition sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:py-3"
            :class="
              problem.id === selectedId
                ? 'bg-primary/6'
                : 'hover:bg-surface-2/60 active:bg-surface-2'
            "
            @click="emit('select', problem)"
          >
            <span class="flex w-full min-w-0 items-center gap-3 sm:w-auto">
              <span
                class="inline-flex h-4.5 w-4.5 shrink-0 items-center justify-center rounded-full border"
                :class="
                  problem.id === selectedId
                    ? 'border-primary bg-primary text-on-primary'
                    : 'border-hairline-hover'
                "
                aria-hidden="true"
              >
                <i v-if="problem.id === selectedId" class="bi bi-check-lg text-micro" />
              </span>
              <span class="min-w-0 line-clamp-2 text-sm font-semibold break-words">{{
                problem.problem_name
              }}</span>
              <DifficultyBadge
                v-if="problem.difficulty"
                :difficulty="problem.difficulty"
                shape="pill"
              />
            </span>
            <span class="flex flex-wrap gap-2 pl-7 sm:shrink-0 sm:justify-end sm:pl-0">
              <span
                v-for="pattern in chipsFor(problem)"
                :key="pattern.id"
                class="tabular inline-flex items-center gap-2 rounded-sm border border-hairline px-2 py-0.5 font-mono text-xs text-on-surface-variant"
              >
                <span class="font-semibold text-on-surface">T{{ pattern.tier }}</span>
                {{ pattern.pattern_name }}
              </span>
            </span>
          </button>
        </li>
      </ul>
    </div>

    <BasePagination
      v-if="meta && meta.last_page > 1"
      class="border-t border-hairline"
      :current-page="meta.current_page"
      :last-page="meta.last_page"
      item-label="problemas"
      :reveal="list"
      @update:page="emit('search', { page: $event })"
    />

    <footer
      class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline px-4 py-3"
    >
      <p class="text-xs text-on-surface-variant">
        ¿Lo resolviste en LeetCode, Codeforces u otro sitio y no está aquí?
      </p>
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-link-45deg"
        icon-position="leading"
        @click="emit('outside')"
      >
        No está en el catálogo
      </BaseButton>
    </footer>
  </section>
</template>
