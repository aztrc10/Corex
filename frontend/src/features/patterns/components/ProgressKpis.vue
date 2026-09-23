<script setup lang="ts">
import { computed } from 'vue'

import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import { calendarDaysBetween, formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import { retentionTone, STRENGTH_LABEL, STRENGTH_TONE } from '@/shared/utils/memory'
import { dueTone, TONE_FILL, TONE_TEXT, TONE_TINT, type Tone } from '@/shared/utils/tone'
import type { StrengthLevels } from '@/features/patterns/types/patterns'
import { dueHeadline } from '@/features/patterns/utils/due'
import {
  intervalProgress,
  pointsDifference,
  strengthScale,
} from '@/features/patterns/utils/progress'
import type { PatternState } from 'types/memory'

const props = defineProps<{
  state: PatternState
  levels: StrengthLevels
  target: number
  now: Date
}>()

const CARD =
  'flex flex-col gap-2.5 rounded-[0.625rem] border border-hairline bg-surface px-4.5 py-4'
const LABEL = 'text-xs font-medium text-on-surface-variant'
const VALUE = 'tabular text-xl leading-none font-semibold tracking-tight'
const HINT = 'text-[0.71875rem] text-on-surface-variant'
const CHIP =
  'inline-flex items-center gap-1.5 self-start rounded-md px-2 py-0.75 text-[0.6875rem] font-semibold'
const chipClass = (tone: Tone) => [TONE_TINT[tone], TONE_TEXT[tone]]

const strengthFill = computed(() => TONE_FILL[STRENGTH_TONE[props.state.strength]])

const days = (value: number) => `${value} ${value === 1 ? 'día' : 'días'}`

// --- Recall today -----------------------------------------------------------------------------

const retention = computed(() => props.state.retention)

const recall = computed(() => {
  if (retention.value === null) return null
  const gap = pointsDifference(retention.value, props.target)

  return gap >= 0
    ? { good: true, chip: gap === 0 ? 'Justo en la meta' : `+${gap} sobre la meta` }
    : { good: false, chip: `−${-gap} bajo la meta · repasa` }
})

// --- Forgetting since the last review ---------------------------------------------------------

const forgetting = computed(() => {
  const now = retention.value
  const after = props.state.retrievability
  const last = parseApiDate(props.state.last_review)
  if (now === null || after === null || !last) return null

  const drop = pointsDifference(after, now)
  const elapsed = calendarDaysBetween(last, props.now)

  return {
    after,
    now,
    good: drop <= 0,
    chip: drop <= 0 ? 'Sin cambios' : `−${drop} en ${elapsed === 0 ? 'horas' : days(elapsed)}`,
  }
})

// --- Strength ---------------------------------------------------------------------------------

const scale = computed(() =>
  props.state.stability === null ? null : strengthScale(props.state.stability, props.levels),
)

const zones = computed(() => {
  const bar = scale.value
  if (!bar) return []
  const { fragile_below: growing, solid_from: solid } = props.levels

  return [
    { key: 'fragile' as const, share: bar.growingFromPct, range: `0–${growing} d` },
    {
      key: 'growing' as const,
      share: bar.solidFromPct - bar.growingFromPct,
      range: `${growing}–${solid} d`,
    },
    { key: 'solid' as const, share: 100 - bar.solidFromPct, range: `${solid}+ d` },
  ]
})

const zoneColumns = computed(() => zones.value.map((zone) => `${zone.share}fr`).join(' '))

// --- Next review ------------------------------------------------------------------------------

const schedule = computed(() => {
  const due = parseApiDate(props.state.next_review_due)
  const last = parseApiDate(props.state.last_review)
  const progress = intervalProgress(props.state, props.now)
  if (!due || !last || !progress) return null

  const overdue = progress.remainingDays < 0
  const today = !overdue && calendarDaysBetween(props.now, due) === 0

  return {
    overdue,
    today,
    tone: dueTone(overdue, today),
    headline: dueHeadline(due, props.now),
    fillPct: Math.round(progress.ratio * 100),
    lateDays: overdue ? Math.max(1, calendarDaysBetween(due, props.now)) : 0,
    from: formatDayMonth(last),
    to: formatDayMonth(due),
  }
})
</script>

<template>
  <div class="grid gap-3 md:grid-cols-2">
    <section :class="CARD" aria-labelledby="kpi-recall">
      <h2 id="kpi-recall" :class="LABEL">Recuerdo hoy</h2>
      <template v-if="recall && retention !== null">
        <span :class="[VALUE, 'font-mono', TONE_TEXT[retentionTone(retention)]]">
          {{ percent(retention) }}
        </span>
        <span :class="[CHIP, chipClass(recall.good ? 'success' : 'danger')]">
          <i
            :class="['bi', recall.good ? 'bi-check-circle' : 'bi-exclamation-circle']"
            aria-hidden="true"
          />
          {{ recall.chip }}
        </span>
        <span :class="HINT">
          Meta <span class="tabular font-mono text-on-surface">{{ percent(target) }}</span>
        </span>
      </template>
      <span v-else :class="HINT">Aún sin medir</span>
    </section>

    <section :class="CARD" aria-labelledby="kpi-forgetting">
      <h2 id="kpi-forgetting" :class="LABEL">Olvido</h2>
      <template v-if="forgetting">
        <span :class="[VALUE, 'flex items-center gap-2 font-mono']">
          <span class="text-on-surface-variant">{{ percent(forgetting.after) }}</span>
          <i class="bi bi-arrow-right text-sm text-on-surface-variant" aria-hidden="true" />
          <span class="text-on-surface">{{ percent(forgetting.now) }}</span>
        </span>
        <span :class="[CHIP, chipClass(forgetting.good ? 'success' : 'danger')]">
          <i
            :class="['bi', forgetting.good ? 'bi-check-circle' : 'bi-graph-down-arrow']"
            aria-hidden="true"
          />
          {{ forgetting.chip }}
        </span>
        <span :class="HINT">Desde tu último repaso</span>
      </template>
      <span v-else :class="HINT">Aún sin repasos</span>
    </section>

    <section :class="CARD" aria-labelledby="kpi-strength">
      <h2 id="kpi-strength" :class="LABEL">Fuerza</h2>
      <template v-if="scale && state.stability !== null">
        <div class="flex flex-wrap items-center gap-2.5">
          <StrengthBadge :strength="state.strength" />
          <span :class="HINT">
            <span class="tabular font-mono text-on-surface">{{ state.stability.toFixed(1) }}</span>
            días estable
          </span>
        </div>

        <div class="flex flex-col gap-1.5 pt-1">
          <div class="relative h-2 rounded-[3px] bg-on-surface/8" aria-hidden="true">
            <span
              class="meter-fill absolute inset-y-0 left-0 rounded-[3px]"
              :class="strengthFill"
              :style="{ width: `${scale.fillPct}%` }"
            />
            <span
              v-for="mark in [scale.growingFromPct, scale.solidFromPct]"
              :key="mark"
              class="absolute -top-0.5 h-3 w-px bg-on-surface-variant/60"
              :style="{ left: `${mark}%` }"
            />
            <span
              class="absolute top-1/2 h-3.5 w-3.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-surface"
              :class="strengthFill"
              :style="{ left: `${scale.fillPct}%` }"
            />
          </div>
          <div class="grid text-center" :style="{ gridTemplateColumns: zoneColumns }">
            <span
              v-for="zone in zones"
              :key="zone.key"
              class="flex min-w-0 flex-col truncate text-[0.65625rem]"
              :class="
                state.strength === zone.key
                  ? ['font-semibold', TONE_TEXT[STRENGTH_TONE[zone.key]]]
                  : 'text-on-surface-variant'
              "
            >
              {{ STRENGTH_LABEL[zone.key] }}
              <span class="tabular font-mono font-normal opacity-75">{{ zone.range }}</span>
            </span>
          </div>
        </div>

        <span :class="HINT">
          <template v-if="scale.nextLevel">
            <span class="tabular font-mono text-on-surface">{{ scale.daysToNext.toFixed(1) }}</span>
            días más para {{ STRENGTH_LABEL[scale.nextLevel] }}
          </template>
          <template v-else>Nivel máximo</template>
        </span>
      </template>
      <span v-else :class="HINT">Aún sin medir</span>
    </section>

    <section :class="CARD" aria-labelledby="kpi-schedule">
      <h2 id="kpi-schedule" :class="LABEL">Próximo repaso</h2>
      <template v-if="schedule">
        <span :class="[VALUE, TONE_TEXT[schedule.tone]]">
          {{ schedule.headline }}
        </span>
        <span
          :class="[
            CHIP,
            chipClass(schedule.overdue ? 'danger' : schedule.today ? 'warning' : 'success'),
          ]"
        >
          <i
            :class="[
              'bi',
              schedule.overdue || schedule.today ? 'bi-exclamation-circle' : 'bi-check-circle',
            ]"
            aria-hidden="true"
          />
          {{ schedule.overdue ? 'Repásalo ya' : schedule.today ? 'Toca hoy' : 'Aún no toca' }}
        </span>

        <div class="flex flex-col gap-1.5 pt-1">
          <div
            class="relative h-2 rounded-[3px] bg-on-surface/8"
            role="progressbar"
            :aria-valuenow="schedule.fillPct"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-label="Tiempo transcurrido hasta el próximo repaso"
          >
            <span
              class="meter-fill absolute inset-y-0 left-0 rounded-[3px]"
              :class="TONE_FILL[schedule.tone]"
              :style="{ width: `${schedule.fillPct}%` }"
            />
            <span
              v-if="!schedule.overdue"
              class="absolute top-1/2 h-3.5 w-3.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-surface"
              :class="TONE_FILL[schedule.tone]"
              :style="{ left: `${schedule.fillPct}%` }"
            />
          </div>
          <div
            class="tabular flex items-center justify-between gap-3 font-mono text-[0.65625rem] text-on-surface-variant"
          >
            <span>{{ schedule.from }}</span>
            <span v-if="schedule.overdue" class="font-sans font-semibold text-danger">
              {{ days(schedule.lateDays) }} de retraso
            </span>
            <span>{{ schedule.to }}</span>
          </div>
        </div>
      </template>
      <span v-else :class="HINT">Sin programar</span>
    </section>
  </div>
</template>
