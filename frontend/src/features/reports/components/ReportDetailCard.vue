<script setup lang="ts">
import { computed } from 'vue'

import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import ProblemSourceBadge from '@/shared/components/ui/ProblemSourceBadge.vue'
import ResultBadge from '@/shared/components/ui/ResultBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import { formatDayMonthTime, parseApiDate } from '@/shared/utils/date'
import { clock, difficultyScore, percent } from '@/shared/utils/format'
import { openProblemLabel, retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import type { ReportItem } from '@/features/reports/types/reports'

const props = defineProps<{ report: ReportItem }>()

const state = computed(() => props.report.pattern_state ?? null)
const stability = computed(() => state.value?.stability?.toFixed(1) ?? '—')

function dateTime(iso: string | null | undefined): string {
  const date = parseApiDate(iso)

  return date ? formatDayMonthTime(date) : '—'
}
</script>

<template>
  <article
    class="mx-auto w-full max-w-[41.25rem] overflow-hidden rounded-xl border border-hairline bg-canvas"
  >
    <header class="border-b border-hairline bg-surface px-6 py-4">
      <RouterLink
        :to="{ name: 'reports' }"
        class="inline-flex items-center gap-2 text-xs text-on-surface-variant transition hover:text-on-surface max-sm:touch-target"
      >
        <i class="bi bi-chevron-left text-micro" aria-hidden="true" />
        Historial
      </RouterLink>
      <div class="mt-3 flex flex-wrap items-start justify-between gap-5">
        <div class="min-w-0">
          <h1 tabindex="-1" class="text-xl leading-tight font-bold tracking-tight outline-none">
            {{ report.problem.problem_name }}
          </h1>
          <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-on-surface-variant">
            <DifficultyBadge
              v-if="report.problem.difficulty"
              :difficulty="report.problem.difficulty"
              shape="pill"
            />
            <ProblemSourceBadge :source="report.problem.source" />
            <span>
              {{ report.pattern.pattern_name }} ·
              <span class="tabular font-mono">T{{ report.pattern.tier }}</span>
            </span>
            <a
              v-if="report.problem.url"
              :href="report.problem.url"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1 text-primary-accent hover:underline max-sm:touch-target"
              :aria-label="openProblemLabel(report.problem.problem_name, report.problem.platform)"
            >
              Abrir problema
              <i class="bi bi-box-arrow-up-right text-micro" aria-hidden="true" />
            </a>
          </div>
        </div>
        <div
          class="flex flex-wrap items-center gap-x-3 gap-y-2 max-sm:w-full sm:flex-col sm:items-end"
        >
          <ResultBadge :result="report.result" />
          <span class="tabular font-mono text-xs text-on-surface-variant">
            {{ dateTime(report.created_at) }}
          </span>
          <span
            v-if="report.review_duration !== null"
            class="tabular font-mono text-xs text-on-surface-variant"
          >
            {{ clock(report.review_duration) }}
          </span>
        </div>
      </div>
    </header>

    <section class="flex flex-col gap-3 px-6 py-4" aria-labelledby="pattern-state-title">
      <div class="flex items-center justify-between gap-3">
        <h2 id="pattern-state-title" class="field-label">Estado actual del patrón</h2>
        <span class="text-xs text-on-surface-variant">{{ report.pattern.pattern_name }}</span>
      </div>

      <p v-if="!state" class="text-xs text-on-surface-variant">
        Este patrón aún no tiene estado de memoria.
      </p>
      <template v-else>
        <div class="flex flex-wrap items-center gap-2">
          <StrengthBadge :strength="state.strength" />
          <MemoryStateBadge :state="state.state" />
        </div>
        <!-- On phones the three values read as label/value rows: in three columns "ESTABILIDAD" is
             wider than its cell. -->
        <dl
          class="grid overflow-hidden rounded-lg border border-hairline bg-surface card-depth sm:grid-cols-3"
        >
          <div
            class="flex items-baseline justify-between gap-3 border-b border-hairline px-4 py-3 sm:block sm:border-r sm:border-b-0"
          >
            <dt class="field-label">Estabilidad</dt>
            <dd class="tabular font-mono text-base sm:mt-1">
              {{ stability }} <span class="text-on-surface-variant">días</span>
            </dd>
          </div>
          <div
            class="flex items-baseline justify-between gap-3 border-b border-hairline px-4 py-3 sm:block sm:border-r sm:border-b-0"
          >
            <dt class="field-label">Dificultad</dt>
            <dd class="tabular font-mono text-base sm:mt-1">
              {{ difficultyScore(state.difficulty) }}
              <span class="text-on-surface-variant">/ 10</span>
            </dd>
          </div>
          <div class="flex items-baseline justify-between gap-3 px-4 py-3 sm:block">
            <dt class="field-label">Retención</dt>
            <dd
              class="tabular font-mono text-base sm:mt-1"
              :class="TONE_TEXT[retentionTone(state.retention)]"
            >
              {{ percent(state.retention) }}
            </dd>
          </div>
        </dl>
        <dl class="grid grid-cols-2 overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
          <div class="border-r border-hairline px-4 py-3">
            <dt class="field-label">Último repaso</dt>
            <dd class="tabular mt-1 font-mono text-ui">
              {{ dateTime(state.last_review) }}
            </dd>
          </div>
          <div class="px-4 py-3">
            <dt class="field-label">Próximo repaso</dt>
            <dd class="tabular mt-1 font-mono text-ui">
              {{ dateTime(state.next_review_due) }}
            </dd>
          </div>
        </dl>
        <p class="text-xs leading-relaxed text-on-surface-variant">
          Los valores son los del patrón hoy, no los del momento del intento.
        </p>
      </template>
    </section>
  </article>
</template>
