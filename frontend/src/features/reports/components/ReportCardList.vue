<script setup lang="ts">
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import ResultBadge from '@/shared/components/ui/ResultBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { formatDayMonth, formatTime, parseApiDate } from '@/shared/utils/date'
import { clock } from '@/shared/utils/format'
import type { ReportItem } from '@/features/reports/types/reports'

defineProps<{ reports: ReportItem[] }>()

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
  <ul class="flex flex-col gap-2.5" aria-label="Historial de intentos">
    <li v-for="report in reports" :key="report.id">
      <RouterLink
        :to="{ name: 'reports.show', params: { report: report.id } }"
        class="flex flex-col gap-2.25 rounded-lg border border-hairline bg-surface px-3.25 py-3 transition hover:border-hairline-hover active:bg-surface-2"
      >
        <span class="flex items-center gap-2">
          <span class="min-w-0 truncate text-[0.84375rem] font-semibold">
            {{ report.problem.problem_name }}
          </span>
          <i
            class="bi bi-chevron-right ml-auto text-[0.625rem] text-on-surface-variant"
            aria-hidden="true"
          />
        </span>

        <span class="flex flex-wrap items-center gap-2">
          <ResultBadge :result="report.result" size="sm" />
          <DifficultyBadge
            v-if="report.problem.difficulty"
            :difficulty="report.problem.difficulty"
            shape="pill"
          />
          <StrengthBadge
            v-if="report.pattern_state"
            :strength="report.pattern_state.strength"
            appearance="dot"
          />
        </span>

        <span class="flex items-center gap-1.75 text-[0.71875rem] text-on-surface-variant">
          <TierChip :tier="report.pattern.tier" />
          <span class="min-w-0 truncate">{{ report.pattern.pattern_name }}</span>
        </span>

        <span
          class="tabular flex items-center justify-between gap-2.5 font-mono text-[0.71875rem] text-on-surface-variant"
        >
          <span>{{ day(report.created_at) }} · {{ time(report.created_at) }}</span>
          <span :class="report.review_duration === null ? '' : 'text-on-surface'">
            {{ clock(report.review_duration) }}
          </span>
        </span>
      </RouterLink>
    </li>
  </ul>
</template>
