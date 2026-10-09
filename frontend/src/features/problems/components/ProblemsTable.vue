<script setup lang="ts">
import BaseTable from '@/shared/components/data/BaseTable.vue'
import type { TableColumn } from '@/shared/components/data/types'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import type { CatalogProblem } from '@/features/problems/types/problems'
import { reportProblemRoute } from '@/features/problems/utils/routes'

defineProps<{ problems: CatalogProblem[] }>()

const columns: TableColumn[] = [
  { key: 'problem', label: 'Problema', maxWidth: '18.75rem' },
  { key: 'platform', label: 'Plataforma' },
  { key: 'difficulty', label: 'Dificultad' },
  { key: 'patterns', label: 'Patrones', maxWidth: '15.625rem' },
  { key: 'actions', label: 'Acciones', align: 'right' },
]

const LINK =
  'inline-flex h-7 items-center rounded-md border border-hairline bg-canvas px-3 text-xs whitespace-nowrap transition hover:border-hairline-hover'
</script>

<template>
  <BaseTable :columns="columns" :rows="problems" row-key="id" caption="Catálogo de problemas">
    <template #cell-problem="{ row }">
      <RouterLink
        :to="{ name: 'problems.show', params: { problem: row.slug } }"
        class="block truncate font-semibold text-primary-accent hover:underline"
      >
        {{ row.problem_name }}
      </RouterLink>
    </template>
    <template #cell-platform="{ row }">
      <span :class="row.platform ? '' : 'text-on-surface-variant'">
        {{ row.platform ? PLATFORM_LABEL[row.platform] : '—' }}
      </span>
    </template>
    <template #cell-difficulty="{ row }">
      <DifficultyBadge
        v-if="row.difficulty"
        :difficulty="row.difficulty"
        :rating="row.rating"
        shape="pill"
      />
      <span v-else class="text-on-surface-variant">—</span>
    </template>
    <template #cell-patterns="{ row }">
      <span class="flex flex-wrap items-center gap-2">
        <span
          v-for="pattern in row.patterns"
          :key="pattern.id"
          class="inline-flex items-center gap-1 text-xs text-on-surface-variant"
        >
          <TierChip :tier="pattern.tier" />
          {{ pattern.pattern_name }}
        </span>
      </span>
    </template>
    <template #cell-actions="{ row }">
      <div class="flex items-center justify-end gap-2">
        <RouterLink
          :to="{ name: 'problems.show', params: { problem: row.slug } }"
          :class="[LINK, 'text-on-surface-variant']"
        >
          Detalle
        </RouterLink>
        <RouterLink
          :to="reportProblemRoute(row.slug)"
          :class="[LINK, 'font-medium text-primary-accent']"
        >
          Registrar intento
        </RouterLink>
      </div>
    </template>
    <template v-if="$slots.footer" #footer>
      <slot name="footer" />
    </template>
  </BaseTable>
</template>
