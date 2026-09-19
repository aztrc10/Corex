<script setup lang="ts">
import BaseTable from '@/shared/components/data/BaseTable.vue'
import type { TableColumn } from '@/shared/components/data/types'
import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import RetentionBar from '@/shared/components/ui/RetentionBar.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { percent } from '@/shared/utils/format'
import { retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import type { PatternCatalogItem } from '@/features/patterns/types/patterns'
import { dueInfo } from '@/features/patterns/utils/due'

const props = defineProps<{ patterns: PatternCatalogItem[]; now: Date }>()

const columns: TableColumn[] = [
  { key: 'pattern', label: 'Patrón' },
  { key: 'problems', label: 'Problemas', mono: true },
  { key: 'state', label: 'Estado' },
  { key: 'retention', label: 'Retención actual' },
  { key: 'due', label: 'Próximo repaso' },
  { key: 'actions', label: 'Acciones', align: 'right' },
]

const due = (row: PatternCatalogItem) => dueInfo(row.state, props.now)

const LINK =
  'inline-flex h-7 items-center rounded-md border border-hairline bg-canvas px-2.5 text-[0.71875rem] transition hover:border-hairline-hover'
</script>

<template>
  <BaseTable :columns="columns" :rows="patterns" row-key="id" caption="Catálogo de patrones">
    <template #cell-pattern="{ row }">
      <div class="flex max-w-72 min-w-0 items-center gap-2.25">
        <TierChip :tier="row.tier" />
        <RouterLink
          :to="{ name: 'patterns.show', params: { pattern: row.slug } }"
          class="truncate font-semibold text-primary-accent hover:underline"
        >
          {{ row.pattern_name }}
        </RouterLink>
      </div>
    </template>
    <template #cell-problems="{ row }">
      <span class="text-on-surface-variant">{{ row.problems_per_pattern }}</span>
    </template>
    <template #cell-state="{ row }">
      <div v-if="row.state" class="flex flex-col items-start gap-1">
        <MemoryStateBadge :state="row.state.state" />
        <StrengthBadge :strength="row.state.strength" appearance="dot" />
      </div>
      <div v-else class="flex flex-col items-start gap-1 text-[0.6875rem] text-on-surface-variant">
        <span>Sin practicar</span>
        <span>Aún sin medir</span>
      </div>
    </template>
    <template #cell-retention="{ row }">
      <div v-if="row.state" class="flex w-28 flex-col gap-1.25">
        <span
          class="tabular font-mono text-[0.8125rem] font-semibold"
          :class="TONE_TEXT[retentionTone(row.state.retention)]"
        >
          {{ percent(row.state.retention) }}
        </span>
        <RetentionBar :retention="row.state.retention" :tone="retentionTone(row.state.retention)" />
      </div>
      <span v-else class="text-on-surface-variant">—</span>
    </template>
    <template #cell-due="{ row }">
      <div class="tabular flex flex-col gap-0.75 font-mono">
        <span
          class="text-[0.78125rem]"
          :class="
            due(row).overdue
              ? 'font-semibold text-danger'
              : row.state
                ? 'font-medium text-on-surface'
                : 'text-on-surface-variant'
          "
        >
          {{ due(row).relative }}
        </span>
        <span class="text-[0.65625rem] text-on-surface-variant">{{ due(row).date }}</span>
      </div>
    </template>
    <template #cell-actions="{ row }">
      <div class="flex items-center justify-end gap-1.5">
        <RouterLink
          :to="{ name: 'patterns.show', params: { pattern: row.slug } }"
          :class="[LINK, 'text-on-surface-variant']"
        >
          Detalle
        </RouterLink>
        <RouterLink
          :to="{ name: 'patterns.progress', params: { pattern: row.slug } }"
          :class="[LINK, 'font-medium text-primary-accent']"
        >
          Progreso
        </RouterLink>
      </div>
    </template>
    <template v-if="$slots.footer" #footer>
      <slot name="footer" />
    </template>
  </BaseTable>
</template>
