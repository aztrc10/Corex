<script setup lang="ts">
import { computed } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import { formatDayMonthTime, parseApiDate } from '@/shared/utils/date'
import { difficultyScore, percent } from '@/shared/utils/format'
import { retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import type { ReportFeedback } from '@/features/reports/types/reports'

const props = withDefaults(
  defineProps<{
    feedback: ReportFeedback
    /** Offers to continue a guided run instead of registering another attempt from scratch. */
    hasNext?: boolean
  }>(),
  { hasNext: false },
)

const emit = defineEmits<{ again: []; history: []; next: [] }>()

const paused = computed(() => props.feedback.meta.cooldown_active)
const advanced = computed(() => props.feedback.meta.schedule_advanced)
const arrival = computed(() => props.feedback.meta.retention_on_arrival)

const nextReview = computed(() => {
  const due = parseApiDate(props.feedback.meta.next_review_due)

  return due ? formatDayMonthTime(due) : '—'
})

const stability = computed(() => props.feedback.state.stability?.toFixed(1) ?? '—')
</script>

<template>
  <article
    class="mx-auto w-full max-w-[41.25rem] overflow-hidden rounded-xl border border-hairline bg-canvas"
  >
    <header class="border-b border-hairline bg-surface px-4 pt-6 pb-4 sm:px-6">
      <p class="flex items-center gap-2">
        <i
          :class="[
            'bi text-sm',
            paused
              ? 'bi-pause-circle-fill text-on-surface-variant'
              : 'bi-check-circle-fill text-success',
          ]"
          aria-hidden="true"
        />
        <span class="field-label">
          {{ paused ? 'Intento registrado · calendario en pausa' : 'Intento registrado' }}
        </span>
      </p>
      <p role="status" class="mt-3 text-xl leading-snug font-semibold tracking-tight text-pretty">
        {{ feedback.message }}
      </p>
      <div class="mt-4 flex flex-wrap items-center gap-2">
        <StrengthBadge :strength="feedback.meta.strength" />
        <MemoryStateBadge :state="feedback.state.state" />
        <span
          class="inline-flex items-center gap-2 rounded-md border border-hairline px-3 py-1 text-xs text-on-surface-variant"
        >
          {{ feedback.pattern.pattern_name }} ·
          <span class="tabular font-mono">T{{ feedback.pattern.tier }}</span>
        </span>
      </div>
    </header>

    <div class="flex flex-col gap-4 px-4 py-4 sm:px-6">
      <div class="flex flex-wrap items-start justify-between gap-5">
        <div>
          <p class="field-label">Próximo repaso</p>
          <p class="tabular mt-1 font-mono text-2xl font-semibold tracking-tight">
            {{ nextReview }}
          </p>
          <p
            class="mt-1 inline-flex items-center gap-2 text-xs"
            :class="advanced ? 'text-success' : 'text-on-surface-variant'"
          >
            <i
              :class="['bi text-micro', advanced ? 'bi-arrow-up-right' : 'bi-dash-lg']"
              aria-hidden="true"
            />
            {{ advanced ? 'El calendario avanzó' : 'El calendario no cambió' }}
          </p>
        </div>
        <div class="text-left sm:text-right">
          <p class="field-label">Llegaste con</p>
          <p
            class="tabular mt-1 font-mono text-2xl font-semibold tracking-tight"
            :class="TONE_TEXT[retentionTone(arrival)]"
          >
            {{ percent(arrival) }}
          </p>
          <p class="mt-1 text-xs text-on-surface-variant">
            {{ arrival === null ? 'aún sin medir' : 'de retención' }}
          </p>
        </div>
      </div>

      <dl class="grid grid-cols-2 overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
        <div class="border-r border-hairline px-4 py-3">
          <dt class="field-label">Estabilidad</dt>
          <dd class="tabular mt-1 font-mono text-base">
            {{ stability }} <span class="text-on-surface-variant">días</span>
          </dd>
        </div>
        <div class="px-4 py-3">
          <dt class="field-label">Dificultad</dt>
          <dd class="tabular mt-1 font-mono text-base">
            {{ difficultyScore(feedback.state.difficulty) }}
            <span class="text-on-surface-variant">/ 10</span>
          </dd>
        </div>
      </dl>

      <div class="flex flex-wrap items-center gap-3">
        <BaseButton
          v-if="hasNext"
          icon="bi-arrow-right"
          icon-position="trailing"
          @click="emit('next')"
        >
          Siguiente repaso
        </BaseButton>
        <BaseButton v-else icon="bi-plus-lg" icon-position="leading" @click="emit('again')">
          Registrar otro intento
        </BaseButton>
        <BaseButton
          variant="ghost"
          icon="bi-clock-history"
          icon-position="leading"
          @click="emit('history')"
        >
          Ver historial
        </BaseButton>
      </div>
    </div>
  </article>
</template>
