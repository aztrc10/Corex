<script setup lang="ts">
import { computed } from 'vue'
import type { RouteLocationRaw } from 'vue-router'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import ProblemSourceBadge from '@/shared/components/ui/ProblemSourceBadge.vue'
import ResultBadge from '@/shared/components/ui/ResultBadge.vue'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { clock } from '@/shared/utils/format'
import type { PatternAttempt } from '@/features/patterns/types/patterns'

const props = defineProps<{
  attempts: PatternAttempt[]
  total: number
  status: 'idle' | 'loading' | 'ok' | 'error'
  error: string
  historyTo: RouteLocationRaw
  /** `recent`: compact side list. `timeline`: dated rows with their duration. */
  variant: 'recent' | 'timeline'
}>()

defineEmits<{ retry: [] }>()

const SHOWN = 5

const shown = computed(() => props.attempts.slice(0, SHOWN))

/** Shared by the column headings and the rows, so both line up. */
const TIMELINE_GRID =
  'grid items-center gap-3 grid-cols-[3.25rem_1fr_auto] sm:grid-cols-[3.75rem_1fr_7rem_4.5rem]'

const RECENT_GRID = 'grid items-center gap-3 grid-cols-[1fr_auto]'

function durationLabel(attempt: PatternAttempt): string {
  return attempt.review_duration === null ? 'Sin tiempo' : clock(attempt.review_duration)
}

function day(iso: string): string {
  const date = parseApiDate(iso)

  return date ? formatDayMonth(date) : '—'
}
</script>

<template>
  <section class="flex flex-col overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
    <header class="flex items-baseline justify-between gap-3 px-4 pt-4 pb-3">
      <h2 v-if="variant === 'recent'" class="field-label">Intentos recientes</h2>
      <h2 v-else class="text-sm font-semibold">Evolución por intentos</h2>
      <RouterLink
        v-if="total > 0"
        :to="historyTo"
        class="text-xs font-medium text-primary-accent hover:underline max-sm:touch-target"
      >
        {{ variant === 'recent' ? 'Ver todo' : 'Ver historial' }}
      </RouterLink>
    </header>

    <div
      v-if="status === 'loading' || status === 'idle'"
      role="status"
      class="loading-in flex flex-col gap-3 px-4 pb-4"
    >
      <span v-for="index in 3" :key="index" class="h-2.5 rounded-xs bg-on-surface/8" />
      <span class="sr-only">Cargando intentos…</span>
    </div>

    <div
      v-else-if="status === 'error'"
      class="flex flex-col items-center gap-2 border-t border-hairline px-4 py-5 text-center"
    >
      <p class="text-xs text-on-surface-variant">{{ error }}</p>
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-arrow-clockwise"
        icon-position="leading"
        @click="$emit('retry')"
      >
        Reintentar
      </BaseButton>
    </div>

    <p
      v-else-if="attempts.length === 0"
      class="flex flex-col items-center gap-2 border-t border-hairline px-4 py-5 text-center text-xs leading-normal text-on-surface-variant"
    >
      <i class="bi bi-list-ul text-base" aria-hidden="true" />
      No hay intentos registrados en este patrón, así que aún no podemos mostrar su evolución.
    </p>

    <template v-else>
      <p
        v-if="variant === 'timeline'"
        class="flex items-center gap-2 px-4 pb-3 text-xs text-on-surface-variant"
      >
        <i class="bi bi-info-circle" aria-hidden="true" />
        {{ `Mostrando los últimos ${shown.length} de ${total} intentos.` }}
      </p>
      <div
        v-if="variant === 'timeline'"
        aria-hidden="true"
        :class="[TIMELINE_GRID, 'field-label border-t border-hairline bg-surface-2/60 px-4 py-2']"
      >
        <span>Fecha</span>
        <span>Problema</span>
        <span>Resultado</span>
        <span class="text-right max-sm:hidden">Duración</span>
      </div>
      <ul>
        <li v-for="attempt in shown" :key="attempt.id" class="border-t border-hairline">
          <RouterLink
            :to="{ name: 'reports.show', params: { report: attempt.id } }"
            class="min-h-11 px-4 py-3 transition hover:bg-surface-2 active:bg-surface-2 sm:min-h-0"
            :class="variant === 'timeline' ? TIMELINE_GRID : RECENT_GRID"
          >
            <span
              v-if="variant === 'timeline'"
              class="tabular font-mono text-xs text-on-surface-variant"
            >
              {{ day(attempt.created_at) }}
            </span>
            <span class="flex min-w-0 flex-col gap-1">
              <span class="flex min-w-0 items-center gap-2">
                <span class="truncate text-xs font-medium">
                  {{ attempt.problem.problem_name }}
                </span>
                <ProblemSourceBadge :source="attempt.problem.source" shape="square" />
              </span>
              <ResultBadge v-if="variant === 'recent'" :result="attempt.result" appearance="dot" />
            </span>
            <ResultBadge v-if="variant === 'timeline'" :result="attempt.result" appearance="dot" />
            <span
              class="tabular text-right font-mono text-xs text-on-surface-variant"
              :class="variant === 'timeline' ? 'max-sm:hidden' : ''"
            >
              {{ variant === 'timeline' ? durationLabel(attempt) : day(attempt.created_at) }}
            </span>
          </RouterLink>
        </li>
      </ul>
    </template>
  </section>
</template>
