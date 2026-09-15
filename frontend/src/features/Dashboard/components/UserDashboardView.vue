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
import {
  RESULT,
  STATE_LABEL,
  STRENGTH,
  clock,
  difficultyScore,
  duration,
  percent,
  plural,
  retentionColor,
  retentionPercent,
  stabilityDays,
  useUserDashboard,
} from '@/features/Dashboard/composables/useUserDashboard'

const {
  store,
  overview,
  subtitle,
  pendingCaption,
  solvedShare,
  lastPracticed,
  curvePoints,
  curveNow,
  curveMarkers,
  curveTicks,
  curveThreshold,
  curveDomain,
  lastReportDate,
  problemUrlLabel,
  strengthSegments,
  patternsStarted,
  atRiskMessage,
  resultSegments,
  queue,
  activityCounts,
  activityTotal,
  activityAxis,
  relativeDue,
  dueDate,
  isOverdue,
} = useUserDashboard()

onMounted(() => store.fetchUserOverview())
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Tu resumen" :subtitle="subtitle" />

    <div
      v-if="store.loadingOverview || (!overview && !store.error)"
      role="status"
      aria-live="polite"
      class="flex flex-col gap-4"
    >
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <BaseCard v-for="slot in 4" :key="slot">
          <div class="flex flex-col gap-2.5">
            <BaseSkeleton width="5rem" intensity="strong" />
            <BaseSkeleton width="3.5rem" height="1.5rem" rounded="md" />
          </div>
        </BaseCard>
      </div>
      <BaseSkeleton height="16rem" rounded="md" />
      <span class="sr-only">Cargando tu resumen…</span>
    </div>

    <div v-else-if="store.error" class="flex flex-col items-start gap-3">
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

    <template v-else-if="overview">
      <!-- Headline metrics -->
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <BaseStatCard
          compact
          label="Reports"
          icon="bi-journal-check"
          :value="overview.metrics.total_reports"
        >
          +{{ overview.metrics.reports_last_7_days }} esta semana
        </BaseStatCard>
        <BaseStatCard
          compact
          label="Repasos pendientes"
          icon="bi-calendar-check"
          :value="overview.reviews.pending"
          :unit="plural(overview.reviews.pending, 'patrón', 'patrones')"
        >
          <span :class="pendingCaption.overdue ? 'font-semibold text-danger' : ''">
            {{ pendingCaption.text }}
          </span>
        </BaseStatCard>
        <BaseStatCard
          compact
          label="Resueltos sin pista"
          icon="bi-check2-circle"
          :value="solvedShare"
        >
          {{ overview.metrics.solved_without_hint }} de {{ overview.metrics.total_reports }}
          {{ plural(overview.metrics.total_reports, 'intento', 'intentos') }}
        </BaseStatCard>
        <BaseStatCard
          compact
          label="Tiempo medio"
          icon="bi-stopwatch"
          :value="clock(overview.metrics.average_review_duration_ms)"
        >
          Por intento, últimos 30 días
        </BaseStatCard>
      </div>

      <!-- Learning curve + last report -->
      <BaseEmptyState
        v-if="!lastPracticed || !overview.last_report"
        icon="bi-activity"
        title="Aún no has practicado ningún patrón"
        description="Registra tu primer intento para ver tu curva de retención."
      />

      <div v-else class="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <BaseCard :padded="false">
          <div class="flex items-start justify-between gap-4 px-4.5 pt-4">
            <div class="flex flex-col gap-2">
              <span class="field-label">Curva de aprendizaje · último patrón practicado</span>
              <div class="flex flex-wrap items-center gap-2.5">
                <BaseBadge mono>T{{ lastPracticed.pattern.tier }}</BaseBadge>
                <span class="text-base font-bold tracking-tight">
                  {{ lastPracticed.pattern.pattern_name }}
                </span>
                <BaseBadge v-if="lastPracticed.state" shape="pill" icon="bi-arrow-repeat">
                  {{ STATE_LABEL[lastPracticed.state.state] }}
                </BaseBadge>
              </div>
            </div>
            <div class="text-right">
              <p class="field-label">Retención hoy</p>
              <p class="tabular font-mono text-[1.625rem] font-bold text-telemetry-cyan">
                {{ percent(lastPracticed.retention) }}
              </p>
            </div>
          </div>

          <div class="px-4.5 pt-2.5">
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
            <div class="border-hairline px-4.5 py-3 sm:border-r">
              <dt class="field-label">Estabilidad</dt>
              <dd class="tabular mt-1 font-mono text-sm font-bold">
                {{ stabilityDays(lastPracticed.state?.stability) }}
              </dd>
            </div>
            <div class="border-hairline px-4.5 py-3 sm:border-r">
              <dt class="field-label">Dificultad</dt>
              <dd class="tabular mt-1 font-mono text-sm font-bold">
                {{ difficultyScore(lastPracticed.state?.difficulty) }}
                <span class="font-normal text-on-surface-variant">/ 10</span>
              </dd>
            </div>
            <div class="border-hairline px-4.5 py-3 sm:border-r">
              <dt class="field-label">Intentos</dt>
              <dd class="tabular mt-1 font-mono text-sm font-bold">
                {{ lastPracticed.attempts }}
              </dd>
            </div>
            <div class="px-4.5 py-3">
              <dt class="field-label">Próximo repaso</dt>
              <dd
                class="tabular mt-1 font-mono text-sm font-bold"
                :class="isOverdue(lastPracticed.state?.next_review_due) ? 'text-danger' : ''"
              >
                {{ relativeDue(lastPracticed.state?.next_review_due) }}
              </dd>
            </div>
          </dl>
        </BaseCard>

        <BaseCard :padded="false">
          <div class="flex items-center justify-between gap-3 px-4.5 pt-4">
            <span class="field-label">Tu último report</span>
            <span class="tabular font-mono text-[0.6875rem] text-on-surface-variant">
              {{ lastReportDate }}
            </span>
          </div>
          <div class="px-4.5 pt-3">
            <p class="text-sm leading-snug font-bold">
              {{ overview.last_report.problem.problem_name }}
            </p>
            <div class="mt-1.5 flex flex-wrap items-center gap-2">
              <a
                v-if="overview.last_report.problem.url"
                :href="overview.last_report.problem.url"
                target="_blank"
                rel="noopener noreferrer"
                class="max-w-56 truncate font-mono text-[0.65rem] text-on-surface-variant transition hover:text-primary"
              >
                {{ problemUrlLabel }}
              </a>
              <DifficultyBadge
                v-if="overview.last_report.problem.difficulty"
                :difficulty="overview.last_report.problem.difficulty"
                shape="pill"
              />
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2">
              <span
                class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-bold"
                :class="RESULT[overview.last_report.result].tone"
              >
                <i
                  :class="['bi', RESULT[overview.last_report.result].icon, 'text-xs']"
                  aria-hidden="true"
                />
                {{ RESULT[overview.last_report.result].label }}
              </span>
              <span
                v-if="overview.last_report.review_duration !== null"
                class="tabular inline-flex items-center gap-1.5 rounded-md border border-hairline px-2.5 py-1.5 font-mono text-xs text-on-surface-variant"
              >
                <i class="bi bi-stopwatch text-[0.6875rem]" aria-hidden="true" />
                {{ duration(overview.last_report.review_duration) }}
              </span>
            </div>
          </div>

          <div class="mt-3.5 flex flex-col gap-2.5 border-t border-hairline px-4.5 py-3">
            <div class="flex items-center justify-between gap-3">
              <p class="field-label">Estado de tu memoria</p>
              <BaseBadge
                v-if="lastPracticed.strength"
                :variant="STRENGTH[lastPracticed.strength].variant"
                shape="pill"
                dot
              >
                {{ STRENGTH[lastPracticed.strength].label }}
              </BaseBadge>
            </div>
            <div class="flex items-center justify-between text-xs">
              <span class="text-on-surface-variant">Estabilidad</span>
              <span class="tabular font-mono font-semibold">
                {{ stabilityDays(lastPracticed.state?.stability) }}
              </span>
            </div>
            <div class="flex items-center justify-between text-xs">
              <span class="text-on-surface-variant">Dificultad</span>
              <span class="tabular font-mono font-semibold">
                {{ difficultyScore(lastPracticed.state?.difficulty) }}
              </span>
            </div>
            <div class="flex items-center justify-between text-xs">
              <span class="text-on-surface-variant">Próximo repaso</span>
              <span class="tabular font-mono font-semibold">
                {{ dueDate(lastPracticed.state?.next_review_due) }}
              </span>
            </div>
          </div>

          <p
            class="border-t border-hairline px-4.5 py-2.75 text-[0.6875rem] text-on-surface-variant"
          >
            Patrón asignado:
            <span class="font-semibold text-on-surface">
              {{ overview.last_report.pattern.pattern_name }}
            </span>
          </p>
        </BaseCard>
      </div>

      <!-- Memory strength + upcoming reviews -->
      <div class="grid items-start gap-6 lg:grid-cols-2">
        <BaseCard :padded="false">
          <div class="flex flex-col gap-3.5 px-4.5 py-4">
            <div class="flex items-baseline justify-between gap-3">
              <span class="field-label">Fuerza de memoria por patrón</span>
              <span class="text-[0.6875rem] text-on-surface-variant">
                <span class="tabular font-mono font-bold text-on-surface">
                  {{ patternsStarted }}
                </span>
                {{ plural(patternsStarted, 'patrón iniciado', 'patrones iniciados') }}
              </span>
            </div>
            <BaseDistributionBar
              :segments="strengthSegments"
              label="Distribución de la fuerza de memoria de tus patrones"
            />
            <p
              v-if="atRiskMessage"
              class="flex items-center gap-2 border-t border-hairline pt-2.75 text-[0.71875rem] text-on-surface-variant"
            >
              <i
                class="bi bi-exclamation-triangle text-[0.6875rem] text-danger"
                aria-hidden="true"
              />
              {{ atRiskMessage }}
            </p>
          </div>
        </BaseCard>

        <BaseCard :padded="false">
          <div class="flex items-center justify-between gap-3 px-4.5 pt-4 pb-3">
            <span class="field-label">Próximos repasos</span>
            <span class="text-[0.6875rem] text-on-surface-variant">Orden FSRS</span>
          </div>
          <p
            v-if="queue.length === 0"
            class="border-t border-hairline px-4.5 py-6 text-center text-xs text-on-surface-variant"
          >
            Sin patrones programados.
          </p>
          <div
            v-for="(item, index) in queue"
            :key="item.pattern.id"
            class="flex items-center gap-3 border-t border-hairline px-4.5 py-2.75"
          >
            <BaseBadge mono>T{{ item.pattern.tier }}</BaseBadge>
            <span class="min-w-0 flex-1 truncate text-[0.8125rem] font-bold">
              {{ item.pattern.pattern_name }}
            </span>
            <span
              class="h-1.25 w-19.5 shrink-0 overflow-hidden rounded-sm bg-on-surface/10"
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
            <span class="tabular w-8.5 text-right font-mono text-[0.71875rem] font-semibold">
              {{ percent(item.retention) }}
            </span>
            <span
              class="w-18 text-right text-[0.6875rem] whitespace-nowrap"
              :class="
                isOverdue(item.next_review_due)
                  ? 'font-bold text-danger'
                  : 'text-on-surface-variant'
              "
            >
              {{ relativeDue(item.next_review_due) }}
            </span>
          </div>
        </BaseCard>
      </div>

      <!-- Activity + how you solve -->
      <BaseCard :padded="false">
        <div class="grid gap-7 px-4.5 py-4 lg:grid-cols-[minmax(0,1fr)_18.75rem]">
          <div class="flex flex-col gap-3">
            <div class="flex items-baseline justify-between gap-3">
              <span class="field-label">Actividad · últimos 14 días</span>
              <span class="text-[0.6875rem] text-on-surface-variant">
                <span class="tabular font-mono font-bold text-on-surface">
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
              class="flex items-center justify-between font-mono text-[0.625rem] text-on-surface-variant"
            >
              <span>{{ activityAxis.first }}</span>
              <span>{{ activityAxis.middle }}</span>
              <span class="font-semibold text-on-surface">hoy</span>
            </div>
          </div>

          <div class="flex flex-col gap-3 border-hairline lg:border-l lg:pl-6">
            <span class="field-label">Cómo resuelves</span>
            <BaseDistributionBar
              :segments="resultSegments"
              :columns="1"
              label="Distribución de los resultados de tus intentos"
            />
          </div>
        </div>
      </BaseCard>
    </template>
  </section>
</template>
