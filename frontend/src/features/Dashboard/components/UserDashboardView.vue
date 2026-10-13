<script setup lang="ts">
import { onMounted } from 'vue'

import BaseBarChart from '@/shared/components/charts/BaseBarChart.vue'
import BaseDistributionBar from '@/shared/components/charts/BaseDistributionBar.vue'
import BaseLineChart from '@/shared/components/charts/BaseLineChart.vue'
import BaseStatCard from '@/shared/components/data/BaseStatCard.vue'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import ProblemSourceBadge from '@/shared/components/ui/ProblemSourceBadge.vue'
import ResultBadge from '@/shared/components/ui/ResultBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import {
  clock,
  duration,
  percent,
  plural,
  retentionPercent,
  stabilityDays,
} from '@/shared/utils/format'
import {
  DIFFICULTY_LABEL,
  DIFFICULTY_TONE,
  openProblemLabel,
  STRENGTH_LABEL,
  STRENGTH_TONE,
} from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import { retentionColor, useUserDashboard } from '@/features/Dashboard/composables/useUserDashboard'
import CompetitiveGoalCard from '@/features/practice/components/CompetitiveGoalCard.vue'
import PendingChecksCard from '@/features/practice/components/PendingChecksCard.vue'

const {
  store,
  demo,
  overview,
  isNew,
  subtitle,
  pendingCaption,
  pendingTone,
  solvedShare,
  solvedTone,
  lastPracticed,
  curvePoints,
  curveNow,
  curveMarkers,
  curveTicks,
  curveThreshold,
  curveDomain,
  recallTone,
  lastDifficulty,
  lastReportDate,
  strengthSegments,
  patternsStarted,
  atRiskMessage,
  resultSegments,
  queue,
  activityCounts,
  activityTotal,
  activityAxis,
  relativeDue,
  isOverdue,
} = useUserDashboard()

onMounted(() => store.fetchUserOverview())

/** Card titles, shared with the pattern screens. */
const TITLE = 'text-sm font-semibold'
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader data-tour="summary" title="Tu resumen" :subtitle="subtitle" />

    <div
      v-if="!overview && !store.error"
      role="status"
      aria-live="polite"
      class="loading-in flex flex-col gap-4"
    >
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <BaseCard v-for="slot in 4" :key="slot">
          <div class="flex flex-col gap-3">
            <BaseSkeleton width="5rem" intensity="strong" />
            <BaseSkeleton width="3.5rem" height="1.5rem" rounded="md" />
          </div>
        </BaseCard>
      </div>
      <BaseSkeleton height="16rem" rounded="md" />
      <span class="sr-only">Cargando tu resumen…</span>
    </div>

    <div v-else-if="store.error" class="state-in flex flex-col items-start gap-3">
      <AlertMessage :message="store.error" icon="bi-exclamation-octagon" />
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-arrow-clockwise"
        icon-position="leading"
        @click="store.fetchUserOverview()"
      >
        Reintentar
      </BaseButton>
    </div>

    <div v-else-if="overview" class="state-in flex flex-col gap-4">
      <!-- Headline metrics: the actionable one leads and takes the width; a new account has none. -->
      <div v-if="!isNew" class="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <BaseStatCard
          compact
          subtle
          label="Repasos pendientes"
          class="sm:col-span-3 lg:col-span-2"
          :tone="pendingTone"
          :value="overview.reviews.pending"
          :unit="plural(overview.reviews.pending, 'patrón', 'patrones')"
        >
          <span class="flex flex-wrap items-center justify-between gap-3">
            {{ pendingCaption }}
            <BaseButton
              v-if="overview.reviews.pending > 0"
              size="sm"
              icon="bi-arrow-right"
              :to="{ name: 'review' }"
            >
              Empezar repaso
            </BaseButton>
          </span>
        </BaseStatCard>
        <BaseStatCard
          compact
          subtle
          label="Intentos"
          :value="overview.metrics.total_reports"
        >
          +{{ overview.metrics.reports_last_7_days }} esta semana
        </BaseStatCard>
        <BaseStatCard
          compact
          subtle
          label="Resueltos sin pista"
          :tone="solvedTone"
          :value="solvedShare"
        >
          {{ overview.metrics.solved_without_hint }} de {{ overview.metrics.total_reports }}
          {{ plural(overview.metrics.total_reports, 'intento', 'intentos') }}
        </BaseStatCard>
        <BaseStatCard
          compact
          subtle
          label="Tiempo medio"
          :value="clock(overview.metrics.average_review_duration_ms)"
        >
          Por intento, últimos 30 días
        </BaseStatCard>
      </div>

      <CompetitiveGoalCard :rating-check="overview.rating_check" />

      <PendingChecksCard />

      <!-- Learning curve + last report -->
      <BaseEmptyState
        v-if="!lastPracticed || !overview.last_report"
        icon="bi-activity"
        title="Registra tu primer intento"
        description="Resuelve un problema donde practiques y anota cómo te fue. Aquí verás tu curva de retención."
      >
        <BaseButton
          size="sm"
          icon="bi-journal-text"
          icon-position="leading"
          :to="{ name: 'reports.create' }"
        >
          Registrar intento
        </BaseButton>
      </BaseEmptyState>

      <!-- Both cards stretch to the curve's height; the memory block sinks to the bottom so the spare
           room sits inside the card, under the attempt, instead of as a hole below it. -->
      <div v-else class="grid items-stretch gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <BaseCard data-tour="curve" :padded="false" spotlight>
          <div class="flex items-start justify-between gap-4 px-4 pt-4">
            <div class="flex min-w-0 flex-col gap-2">
              <h2 :class="[TITLE, 'flex items-center gap-2']">
                Curva de retención de tu ultimo patron practicado
                <BaseBadge v-if="demo">Ejemplo</BaseBadge>
              </h2>
              <div class="flex flex-wrap items-center gap-3">
                <TierChip :tier="lastPracticed.pattern.tier" />
                <RouterLink
                  :to="{ name: 'patterns.show', params: { pattern: lastPracticed.pattern.slug } }"
                  class="text-base font-bold tracking-tight transition hover:text-primary-accent max-sm:touch-target"
                >
                  {{ lastPracticed.pattern.pattern_name }}
                </RouterLink>
                <MemoryStateBadge v-if="lastPracticed.state" :state="lastPracticed.state.state" />
              </div>
            </div>
            <div class="flex flex-col items-end gap-2">
              <span class="text-xs font-medium text-on-surface-variant">Recuerdo hoy</span>
              <span
                class="tabular font-mono text-xl leading-none font-semibold tracking-tight"
                :class="TONE_TEXT[recallTone]"
              >
                {{ percent(lastPracticed.retention) }}
              </span>
            </div>
          </div>

          <div class="px-4 pt-3">
            <BaseLineChart
              v-if="curvePoints.length > 0"
              :points="curvePoints"
              :y-domain="curveDomain"
              :threshold="curveThreshold"
              :split-at="curveNow"
              :guide-at="curveNow"
              :markers="curveMarkers"
              :x-ticks="curveTicks"
              :label="`Curva de retención del patrón ${lastPracticed.pattern.pattern_name}`"
            />
            <p v-else class="py-10 text-center text-xs text-on-surface-variant">
              Sin curva de retención todavía.
            </p>
          </div>

          <dl class="mt-3 grid grid-cols-2 border-t border-hairline sm:grid-cols-4">
            <div
              class="flex flex-col gap-1 border-hairline px-4 py-3 max-sm:border-r max-sm:border-b sm:border-r"
            >
              <dt class="text-xs text-on-surface-variant">Fuerza</dt>
              <dd
                class="text-sm font-semibold"
                :class="
                  lastPracticed.strength ? TONE_TEXT[STRENGTH_TONE[lastPracticed.strength]] : ''
                "
              >
                {{ lastPracticed.strength ? STRENGTH_LABEL[lastPracticed.strength] : '—' }}
              </dd>
            </div>
            <div class="flex flex-col gap-1 border-hairline px-4 py-3 max-sm:border-b sm:border-r">
              <dt class="text-xs text-on-surface-variant">Dificultad</dt>
              <dd
                class="text-sm font-semibold"
                :class="lastDifficulty ? TONE_TEXT[DIFFICULTY_TONE[lastDifficulty]] : ''"
              >
                {{ lastDifficulty ? DIFFICULTY_LABEL[lastDifficulty] : '—' }}
                <span
                  v-if="lastDifficulty"
                  class="tabular font-mono text-xs font-normal text-on-surface-variant"
                >
                  · {{ lastPracticed.state?.difficulty?.toFixed(1) }}
                </span>
              </dd>
            </div>
            <div class="flex flex-col gap-1 border-hairline px-4 py-3 max-sm:border-r sm:border-r">
              <dt class="text-xs text-on-surface-variant">Intentos</dt>
              <dd class="tabular font-mono text-sm font-semibold">{{ lastPracticed.attempts }}</dd>
            </div>
            <div class="flex flex-col gap-1 px-4 py-3">
              <dt class="text-xs text-on-surface-variant">Próximo repaso</dt>
              <dd
                class="text-sm font-semibold"
                :class="isOverdue(lastPracticed.state?.next_review_due) ? 'text-danger' : ''"
              >
                {{ relativeDue(lastPracticed.state?.next_review_due) }}
              </dd>
            </div>
          </dl>
        </BaseCard>

        <BaseCard :padded="false" class="h-full">
          <div class="flex h-full flex-col">
            <div class="flex items-center justify-between gap-3 px-4 pt-4">
              <h2 :class="[TITLE, 'flex items-center gap-2']">
                Último intento
                <BaseBadge v-if="demo">Ejemplo</BaseBadge>
              </h2>
              <span class="tabular font-mono text-xs text-on-surface-variant">
                {{ lastReportDate }}
              </span>
            </div>
            <div class="px-4 pt-3 pb-4">
              <a
                v-if="overview.last_report.problem.url"
                :href="overview.last_report.problem.url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 text-sm leading-snug font-bold text-primary-accent hover:underline max-sm:touch-target"
                :aria-label="
                  openProblemLabel(
                    overview.last_report.problem.problem_name,
                    overview.last_report.problem.platform,
                  )
                "
              >
                {{ overview.last_report.problem.problem_name }}
                <i class="bi bi-box-arrow-up-right text-xs" aria-hidden="true" />
              </a>
              <p v-else class="text-sm leading-snug font-bold">
                {{ overview.last_report.problem.problem_name }}
              </p>
              <div
                v-if="
                  overview.last_report.problem.difficulty ||
                  overview.last_report.problem.source !== 'catalog'
                "
                class="mt-2 flex flex-wrap items-center gap-2"
              >
                <DifficultyBadge
                  v-if="overview.last_report.problem.difficulty"
                  :difficulty="overview.last_report.problem.difficulty"
                  shape="pill"
                />
                <ProblemSourceBadge :source="overview.last_report.problem.source" />
              </div>
              <div class="mt-3 flex flex-wrap items-center gap-2">
                <ResultBadge :result="overview.last_report.result" />
                <span
                  v-if="overview.last_report.review_duration !== null"
                  class="tabular inline-flex items-center gap-2 rounded-md border border-hairline px-3 py-2 font-mono text-xs text-on-surface-variant"
                >
                  <i class="bi bi-stopwatch text-xs" aria-hidden="true" />
                  {{ duration(overview.last_report.review_duration) }}
                </span>
              </div>
            </div>

            <div class="mt-auto flex flex-col gap-3 border-t border-hairline px-4 py-3">
              <div class="flex items-center justify-between gap-3">
                <p class="field-label">Estado de tu memoria</p>
                <StrengthBadge v-if="lastPracticed.strength" :strength="lastPracticed.strength" />
              </div>
              <div class="flex items-center justify-between text-xs">
                <span class="text-on-surface-variant">Estabilidad</span>
                <span class="tabular font-mono font-semibold">
                  {{ stabilityDays(lastPracticed.state?.stability) }}
                </span>
              </div>
            </div>
          </div>

          <template #footer>
            <p class="text-xs text-on-surface-variant">
              Patrón:
              <span class="font-semibold text-on-surface">
                {{ overview.last_report.pattern.pattern_name }}
              </span>
            </p>
          </template>
        </BaseCard>
      </div>

      <!-- Memory strength + upcoming reviews -->
      <!-- Both cards stretch to the taller one, so the strength legend spreads over the height
           the review queue sets instead of leaving a gap above its footer. -->
      <div class="grid items-stretch gap-4 lg:grid-cols-2">
        <BaseCard :padded="false" class="h-full">
          <div class="flex h-full flex-col gap-4 px-4 py-4">
            <div class="flex items-baseline justify-between gap-3">
              <h2 :class="TITLE">Fuerza de memoria</h2>
              <span class="text-xs text-on-surface-variant">
                <span class="tabular font-mono font-semibold text-on-surface">
                  {{ patternsStarted }}
                </span>
                {{ plural(patternsStarted, 'patrón iniciado', 'patrones iniciados') }}
              </span>
            </div>
            <BaseDistributionBar
              :segments="strengthSegments"
              :columns="1"
              fill
              label="Distribución de la fuerza de memoria de tus patrones"
            />
          </div>
          <template #footer>
            <p class="flex items-center gap-2 text-xs text-on-surface-variant">
              <i
                :class="[
                  'bi text-xs',
                  atRiskMessage
                    ? 'bi-exclamation-triangle text-danger'
                    : 'bi-check-circle text-success',
                ]"
                aria-hidden="true"
              />
              {{ atRiskMessage || 'Ningún patrón en riesgo.' }}
            </p>
          </template>
        </BaseCard>

        <BaseCard :padded="false" class="h-full">
          <div class="flex items-center justify-between gap-3 px-4 pt-4 pb-3">
            <h2 :class="TITLE">Próximos repasos</h2>
            <!-- "Empezar repaso" lives on the pending card above; one action, one place. -->
            <span class="text-xs text-on-surface-variant">El más urgente primero</span>
          </div>
          <p
            v-if="queue.length === 0"
            class="border-t border-hairline px-4 py-6 text-center text-xs text-on-surface-variant"
          >
            Sin patrones programados.
          </p>
          <RouterLink
            v-for="(item, index) in queue"
            :key="item.pattern.id"
            :to="{ name: 'patterns.show', params: { pattern: item.pattern.slug } }"
            class="flex min-h-11 items-center gap-3 border-t border-hairline px-4 py-3 transition hover:bg-surface-2 active:bg-surface-2 sm:min-h-0"
          >
            <TierChip :tier="item.pattern.tier" />
            <span class="min-w-0 flex-1 truncate text-ui font-bold">
              {{ item.pattern.pattern_name }}
            </span>
            <span
              class="h-1.25 w-20 shrink-0 overflow-hidden rounded-sm bg-on-surface/10 max-sm:hidden"
              role="meter"
              :aria-valuenow="retentionPercent(item.retention)"
              aria-valuemin="0"
              aria-valuemax="100"
              :aria-label="`Retención de ${item.pattern.pattern_name}`"
            >
              <span
                class="meter-fill block h-full"
                :style="{
                  width: `${retentionPercent(item.retention) ?? 0}%`,
                  background: retentionColor(item.retention),
                  animationDelay: `${index * 60}ms`,
                }"
              />
            </span>
            <span class="tabular shrink-0 text-right font-mono text-xs font-semibold sm:w-9">
              {{ percent(item.retention) }}
            </span>
            <span
              class="shrink-0 text-right text-xs whitespace-nowrap sm:w-18"
              :class="
                isOverdue(item.next_review_due)
                  ? 'font-bold text-danger'
                  : 'text-on-surface-variant'
              "
            >
              {{ relativeDue(item.next_review_due) }}
            </span>
          </RouterLink>
        </BaseCard>
      </div>

      <!-- Activity + how you solve -->
      <BaseCard :padded="false">
        <div class="grid gap-7 px-4 py-4 lg:grid-cols-[minmax(0,1fr)_18.75rem]">
          <div class="flex flex-col gap-3">
            <div class="flex items-baseline justify-between gap-3">
              <h2 :class="TITLE">Actividad · últimos 14 días</h2>
              <span class="text-xs text-on-surface-variant">
                <span class="tabular font-mono font-semibold text-on-surface">
                  {{ activityTotal }}
                </span>
                {{ plural(activityTotal, 'intento', 'intentos') }}
              </span>
            </div>
            <BaseBarChart
              :values="activityCounts"
              :highlight-last="1"
              label="Intentos registrados por día en los últimos 14 días"
            />
            <div
              class="flex items-center justify-between font-mono text-xs text-on-surface-variant sm:text-micro"
            >
              <span>{{ activityAxis.first }}</span>
              <span>{{ activityAxis.middle }}</span>
              <span class="font-semibold text-on-surface">hoy</span>
            </div>
          </div>

          <div class="flex flex-col gap-3 border-hairline lg:border-l lg:pl-6">
            <h2 :class="TITLE">Tus resultados</h2>
            <BaseDistributionBar
              :segments="resultSegments"
              :columns="1"
              label="Distribución de los resultados de tus intentos"
            />
          </div>
        </div>
      </BaseCard>
    </div>
  </section>
</template>
