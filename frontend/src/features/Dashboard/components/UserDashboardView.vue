<script setup lang="ts">
import { onMounted } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import BaseStatCard from '@/shared/components/data/BaseStatCard.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import LogoutButton from '@/features/auth/components/LogoutButton.vue'
import { useDashboardStore } from '@/features/Dashboard/stores/dashboardStore'
import type { PatternState, StrengthBreakdown } from '@/features/Dashboard/types/dashboard'

const store = useDashboardStore()

onMounted(() => store.fetchUserOverview())

const STRENGTH_LABEL: Record<keyof StrengthBreakdown, string> = {
  building: 'En construcción',
  fragile: 'Frágil',
  growing: 'Creciendo',
  solid: 'Sólido',
}

const STATE_LABEL: Record<PatternState['state'], string> = {
  learning: 'Aprendiendo',
  review: 'Repaso',
  relearning: 'Reaprendiendo',
}

const strengthKeys = Object.keys(STRENGTH_LABEL) as (keyof StrengthBreakdown)[]

function formatNumber(value: number | null): string {
  return value === null ? '—' : value.toFixed(2)
}

function formatDate(value: string | null): string {
  if (!value) return '—'

  return new Intl.DateTimeFormat('es', { dateStyle: 'medium', timeStyle: 'short' }).format(
    new Date(value),
  )
}
</script>

<template>
  <section class="flex flex-col gap-5">
    <AppPageHeader title="Tu resumen">
      <template #actions>
        <LogoutButton />
      </template>
    </AppPageHeader>

    <div
      v-if="store.loadingOverview || (!store.userOverview && !store.error)"
      role="status"
      aria-live="polite"
      class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5"
    >
      <BaseCard v-for="slot in 5" :key="slot">
        <div class="flex flex-col gap-3.5">
          <BaseSkeleton width="5rem" intensity="strong" />
          <BaseSkeleton width="3.5rem" height="2.5rem" rounded="md" />
        </div>
      </BaseCard>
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

    <template v-else-if="store.userOverview">
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <BaseStatCard
          label="Reports"
          icon="bi-journal-check"
          :value="store.userOverview.metrics.total_reports"
        />
        <BaseStatCard
          v-for="key in strengthKeys"
          :key="key"
          :label="STRENGTH_LABEL[key]"
          :value="store.userOverview.strength_breakdown[key]"
        />
      </div>

      <BaseCard v-if="store.userOverview.last_practiced">
        <div class="flex flex-col gap-4">
          <div class="flex flex-wrap items-center gap-2.5">
            <span class="field-label">Último patrón practicado</span>
            <BaseBadge mono>T{{ store.userOverview.last_practiced.pattern.tier }}</BaseBadge>
            <span class="text-sm font-semibold">
              {{ store.userOverview.last_practiced.pattern.pattern_name }}
            </span>
          </div>

          <dl v-if="store.userOverview.last_practiced.state" class="grid gap-4 sm:grid-cols-4">
            <div class="flex flex-col gap-1.5">
              <dt class="field-label">Estado</dt>
              <dd class="text-sm">
                {{ STATE_LABEL[store.userOverview.last_practiced.state.state] }}
              </dd>
            </div>
            <div class="flex flex-col gap-1.5">
              <dt class="field-label">Estabilidad</dt>
              <dd class="tabular font-mono text-sm">
                {{ formatNumber(store.userOverview.last_practiced.state.stability) }}
              </dd>
            </div>
            <div class="flex flex-col gap-1.5">
              <dt class="field-label">Retrievability</dt>
              <dd class="tabular font-mono text-sm">
                {{ formatNumber(store.userOverview.last_practiced.state.retrievability) }}
              </dd>
            </div>
            <div class="flex flex-col gap-1.5">
              <dt class="field-label">Próximo repaso</dt>
              <dd class="tabular font-mono text-sm">
                {{ formatDate(store.userOverview.last_practiced.state.next_review_due) }}
              </dd>
            </div>
          </dl>
          <p v-else class="text-xs text-on-surface-variant">
            Este patrón todavía no tiene estado de memoria.
          </p>
        </div>
      </BaseCard>

      <BaseEmptyState
        v-else
        icon="bi-activity"
        title="Aún no has practicado ningún patrón"
        description="Cuando registres tu primer intento verás aquí tu último patrón practicado."
      />
    </template>
  </section>
</template>
