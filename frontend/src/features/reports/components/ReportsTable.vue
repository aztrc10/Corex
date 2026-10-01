<script setup lang="ts">
import BaseTable from '@/shared/components/data/BaseTable.vue'
import type { TableColumn } from '@/shared/components/data/types'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import ProblemSourceBadge from '@/shared/components/ui/ProblemSourceBadge.vue'
import ResultBadge from '@/shared/components/ui/ResultBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import { formatDayMonth, formatTime, parseApiDate } from '@/shared/utils/date'
import { clock } from '@/shared/utils/format'
import type { ReportItem } from '@/features/reports/types/reports'

defineProps<{ reports: ReportItem[] }>()

const columns: TableColumn[] = [
  { key: 'problem', label: 'Problema' },
  { key: 'pattern', label: 'Patrón' },
  { key: 'result', label: 'Resultado' },
  { key: 'duration', label: 'Duración', mono: true },
  { key: 'created_at', label: 'Fecha' },
  { key: 'pattern_state', label: 'Estado del patrón' },
]

function day(iso: string | null | undefined): string {
  const date = parseApiDate(iso)

  return date ? formatDayMonth(date) : '—'
}

function time(iso: string): string {
  const date = parseApiDate(iso)

  return date ? formatTime(date) : ''
}
</script>

<template>
  <BaseTable :columns="columns" :rows="reports" row-key="id" caption="Historial de intentos">
    <template #cell-problem="{ row }">
      <div class="flex max-w-64 min-w-0 flex-col items-start gap-1">
        <RouterLink
          :to="{ name: 'reports.show', params: { report: row.id } }"
          class="max-w-full truncate font-semibold text-primary-accent hover:underline"
        >
          {{ row.problem.problem_name }}
        </RouterLink>
        <DifficultyBadge
          v-if="row.problem.difficulty"
          :difficulty="row.problem.difficulty"
          shape="pill"
        />
        <ProblemSourceBadge :source="row.problem.source" />
      </div>
    </template>
    <template #cell-pattern="{ row }">
      <div class="flex flex-col gap-1">
        <span>{{ row.pattern.pattern_name }}</span>
        <span class="tabular font-mono text-xs text-on-surface-variant">
          Tier {{ row.pattern.tier }}
        </span>
      </div>
    </template>
    <template #cell-result="{ row }">
      <ResultBadge :result="row.result" size="sm" />
    </template>
    <template #cell-duration="{ row }">
      <span :class="row.review_duration === null ? 'text-on-surface-variant' : ''">
        {{ clock(row.review_duration) }}
      </span>
    </template>
    <template #cell-created_at="{ row }">
      <div class="tabular flex flex-col gap-1 font-mono">
        <span class="text-xs">{{ day(row.created_at) }}</span>
        <span class="text-xs text-on-surface-variant">{{ time(row.created_at) }}</span>
      </div>
    </template>
    <template #cell-pattern_state="{ row }">
      <div v-if="row.pattern_state" class="flex flex-col gap-1">
        <StrengthBadge :strength="row.pattern_state.strength" appearance="dot" />
        <span class="tabular font-mono text-xs text-on-surface-variant">
          Repaso {{ day(row.pattern_state.next_review_due) }}
        </span>
      </div>
      <span v-else class="text-on-surface-variant">—</span>
    </template>
    <template v-if="$slots.footer" #footer>
      <slot name="footer" />
    </template>
  </BaseTable>
</template>
