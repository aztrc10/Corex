<script setup lang="ts">
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import ProblemSourceBadge from '@/shared/components/ui/ProblemSourceBadge.vue'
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
  <ul class="flex flex-col gap-3" aria-label="Historial de intentos">
    <li v-for="report in reports" :key="report.id">
      <RouterLink
        :to="{ name: 'reports.show', params: { report: report.id } }"
        class="flex flex-col gap-2 rounded-lg border border-hairline bg-surface card-depth px-3 py-3 transition hover:border-hairline-hover active:bg-surface-2"
      >
        <span class="flex items-center gap-2">
          <span class="min-w-0 line-clamp-2 text-sm font-semibold break-words">
            {{ report.problem.problem_name }}
          </span>
          <i
            class="bi bi-chevron-right ml-auto text-micro text-on-surface-variant"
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
          <ProblemSourceBadge :source="report.problem.source" />
          <StrengthBadge
            v-if="report.pattern_state"
            :strength="report.pattern_state.strength"
            appearance="dot"
          />
        </span>

        <span class="flex items-center gap-2 text-xs text-on-surface-variant">
          <TierChip :tier="report.pattern.tier" />
          <span class="min-w-0 truncate">{{ report.pattern.pattern_name }}</span>
        </span>

        <span
          class="tabular flex items-center justify-between gap-3 font-mono text-xs text-on-surface-variant"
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
