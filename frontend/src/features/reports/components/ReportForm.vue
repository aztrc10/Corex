<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseRadioCards from '@/shared/components/ui/BaseRadioCards.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import type { RadioCardOption } from '@/shared/components/ui/types'
import { formatDayMonthTime } from '@/shared/utils/date'
import { clock, plural } from '@/shared/utils/format'
import { DIFFICULTY_LABEL, RESULT_LABEL } from '@/shared/utils/memory'
import ProblemPicker from '@/features/reports/components/ProblemPicker.vue'
import { useReportFormStore } from '@/features/reports/stores/reportFormStore'
import { useReportsStore } from '@/features/reports/stores/reportsStore'
import type { ProblemOption } from '@/features/reports/types/reports'
import { digitsOnly, durationError, toReviewDuration } from '@/features/reports/utils/duration'
import type { PatternSummary, ReportResult } from 'types/memory'

const props = withDefaults(
  defineProps<{
    /** Pre-selected problem; step 01 collapses into a summary the user can still undo. */
    suggestedProblem?: ProblemOption | null
    /**
     * The pattern being practised, when the caller already knows it — the roadmap's "Practicar"
     * and the guided review both do. It settles step 02 outright instead of asking again.
     */
    lockedPattern?: PatternSummary | null
  }>(),
  { suggestedProblem: null, lockedPattern: null },
)

const emit = defineEmits<{ cancel: [] }>()

const form = useReportFormStore()
const reports = useReportsStore()

const RESULT_OPTIONS: RadioCardOption[] = [
  {
    value: 'easy_solved',
    label: RESULT_LABEL.easy_solved,
    description: 'Salió sin problema',
    icon: 'bi-emoji-smile',
  },
  {
    value: 'solved',
    label: RESULT_LABEL.solved,
    description: 'Con esfuerzo, pero solo',
    icon: 'bi-check-lg',
  },
  {
    value: 'hinted',
    label: RESULT_LABEL.hinted,
    description: 'Necesitaste ayuda',
    icon: 'bi-lightbulb',
  },
  { value: 'failed', label: RESULT_LABEL.failed, description: 'No lo sacaste', icon: 'bi-x-lg' },
]

const problem = ref<ProblemOption | null>(null)
const patternId = ref<number | null>(null)
/**
 * The settled pattern. While it holds a value the form stops asking which pattern was practised:
 * step 02 disappears, the catalogue narrows to that pattern and the later steps renumber.
 */
const pattern = ref<PatternSummary | null>(null)
const result = ref<ReportResult | null>(null)
const minutes = ref('')
const seconds = ref('')
// The attempt is stamped by the API when it arrives; this only tells the user which day it counts for.
const now = new Date()

function selectProblem(next: ProblemOption) {
  problem.value = next
  patternId.value = patternFor(next)
}

/**
 * Which pattern a freshly picked problem counts under. A settled pattern answers it outright — the
 * catalogue was narrowed by that pattern, so the problem carries it — and failing that, a problem
 * belonging to a single pattern needs no choice either.
 */
function patternFor(next: ProblemOption): number | null {
  const locked = pattern.value
  if (locked && next.patterns.some((option) => option.id === locked.id)) return locked.id

  return next.patterns.length === 1 ? next.patterns[0]!.id : null
}

/** True while the suggestion given by the caller is in place; cleared by "Elegir otro problema". */
const suggested = ref(false)

// Seeding only: the pages issue their own first search, so this must stay free of side effects.
watch(
  () => props.lockedPattern,
  (next) => (pattern.value = next ?? null),
  { immediate: true },
)

// Adopt a suggestion handed in from outside, and re-adopt it when the caller moves to another one.
watch(
  () => props.suggestedProblem,
  (next) => {
    if (!next) return

    problem.value = next
    patternId.value = patternFor(next)
    suggested.value = true
  },
  { immediate: true },
)

/**
 * Swap the problem without losing the pattern. Someone asking for another problem wants a sibling
 * of the same pattern; dropping the pattern too is what used to dump them in the whole catalogue.
 */
function chooseAnotherProblem() {
  suggested.value = false
  problem.value = null
  patternId.value = null
  form.searchProblems({
    pattern: pattern.value?.slug ?? '',
    problem_name: '',
    difficulty: '',
    page: 1,
  })
}

/**
 * Release the settled pattern, bringing step 02 back. The chosen problem stays, so "right problem,
 * wrong pattern" costs one click and nothing typed into steps 03 and 04 is lost.
 */
function unlockPattern() {
  pattern.value = null
  suggested.value = false
  form.searchProblems({ pattern: '', page: 1 })
}

/** Step numbers close up when the pattern step is gone, so the headings never skip a number. */
const steps = computed(() =>
  pattern.value
    ? { pattern: null, result: '02', duration: '03' }
    : { pattern: '02', result: '03', duration: '04' },
)

const patternOptions = computed<RadioCardOption[]>(
  () =>
    problem.value?.patterns.map((pattern) => ({
      value: pattern.id,
      label: pattern.pattern_name,
      meta: `Tier ${pattern.tier}`,
    })) ?? [],
)

const selectedPattern = computed(
  () => problem.value?.patterns.find((pattern) => pattern.id === patternId.value) ?? null,
)

const durationProblem = computed(() => durationError(seconds.value))

const reviewDuration = computed(() =>
  durationProblem.value ? null : toReviewDuration(minutes.value, seconds.value),
)

const canSubmit = computed(
  () =>
    problem.value !== null &&
    selectedPattern.value !== null &&
    result.value !== null &&
    !durationProblem.value,
)

/** What to do about the first validation error, by the field the API attached it to. */
const errorHint = computed<Record<string, string>>(() => ({
  problem_id: 'Revisa el problema elegido en el paso 01.',
  pattern_id: `Elige uno de los patrones del paso ${steps.value.pattern ?? '02'}.`,
  result: `Marca cómo te fue en el paso ${steps.value.result}.`,
  review_duration: `Revisa la duración del paso ${steps.value.duration}.`,
}))

const firstError = computed(() => {
  const [field, messages] = Object.entries(form.fieldErrors)[0] ?? []
  if (!field || !messages?.[0]) return null

  return { message: messages[0], hint: errorHint.value[field] ?? '' }
})

/** Blocks anything but digits as it is typed; pasted text is cleaned by `digitsOnly`. */
function allowDigitsOnly(event: InputEvent) {
  if (event.data && /\D/.test(event.data)) event.preventDefault()
}

function fieldError(field: string): string {
  return form.fieldErrors[field]?.[0] ?? ''
}

function submit() {
  if (!problem.value || !selectedPattern.value || !result.value || durationProblem.value) return

  form.submit(
    {
      problem_id: problem.value.id,
      pattern_id: selectedPattern.value.id,
      result: result.value,
      review_duration: reviewDuration.value,
    },
    selectedPattern.value,
  )
}
</script>

<template>
  <form
    class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_18.75rem]"
    novalidate
    @submit.prevent="submit"
  >
    <div class="flex min-w-0 flex-col gap-4">
      <!-- Not a numbered step: the pattern is already settled, so it reads as context for the
           ones that remain. "Cambiar" is the way back if it was settled wrongly. -->
      <section
        v-if="pattern"
        class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-hairline bg-surface px-4.5 py-3"
        aria-labelledby="locked-pattern-label"
      >
        <span id="locked-pattern-label" class="field-label">Patrón</span>
        <span class="flex min-w-0 items-center gap-2">
          <TierChip :tier="pattern.tier" />
          <span class="truncate text-[0.84375rem] font-semibold">{{ pattern.pattern_name }}</span>
        </span>
        <BaseButton class="ml-auto" variant="ghost" size="sm" @click="unlockPattern">
          Cambiar
        </BaseButton>
      </section>

      <section
        v-if="suggested && problem"
        class="rounded-lg border border-hairline bg-surface px-4.5 py-4"
        aria-labelledby="problem-step"
      >
        <div class="flex flex-wrap items-baseline justify-between gap-3">
          <h2 id="problem-step" class="flex items-baseline gap-2 text-[0.84375rem] font-semibold">
            <span class="tabular font-mono text-[0.65625rem] text-on-surface-variant">01</span>
            Problema elegido
          </h2>
          <BaseButton variant="ghost" size="sm" @click="chooseAnotherProblem">
            Elegir otro problema
          </BaseButton>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2.5">
          <span class="text-[0.84375rem] font-semibold">{{ problem.problem_name }}</span>
          <DifficultyBadge
            v-if="problem.difficulty"
            :difficulty="problem.difficulty"
            shape="pill"
          />
        </div>
        <p v-if="fieldError('problem_id')" class="mt-2 text-xs text-danger">
          {{ fieldError('problem_id') }}
        </p>
      </section>

      <ProblemPicker
        v-else
        :problems="form.problems"
        :meta="form.problemsMeta"
        :filters="form.problemFilters"
        :pattern-options="reports.patternOptions"
        :locked-pattern="pattern"
        :status="form.problemsStatus"
        :selected-id="problem?.id ?? null"
        :error="fieldError('problem_id')"
        @select="selectProblem"
        @search="form.searchProblems($event)"
      />

      <section
        v-if="steps.pattern"
        class="rounded-lg border border-hairline bg-surface px-4.5 py-4"
        aria-labelledby="pattern-step"
      >
        <div class="flex items-baseline justify-between gap-3">
          <h2 id="pattern-step" class="flex items-baseline gap-2 text-[0.84375rem] font-semibold">
            <span class="tabular font-mono text-[0.65625rem] text-on-surface-variant">{{
              steps.pattern
            }}</span>
            ¿Bajo qué patrón lo practicaste?
          </h2>
          <span v-if="problem" class="text-[0.6875rem] text-on-surface-variant">
            Este problema tiene {{ problem.patterns.length }}
            {{ plural(problem.patterns.length, 'patrón', 'patrones') }}
          </span>
        </div>
        <p v-if="!problem" class="mt-3 text-xs text-on-surface-variant">
          Primero elige un problema.
        </p>
        <BaseRadioCards
          v-else
          class="mt-3"
          label="Patrón"
          :options="patternOptions"
          :model-value="patternId"
          :error="fieldError('pattern_id')"
          @update:model-value="patternId = Number($event)"
        />
      </section>

      <div class="grid items-start gap-4 md:grid-cols-[minmax(0,1fr)_15.625rem]">
        <section
          class="rounded-lg border border-hairline bg-surface px-4.5 py-4"
          aria-labelledby="result-step"
        >
          <h2 id="result-step" class="flex items-baseline gap-2 text-[0.84375rem] font-semibold">
            <span class="tabular font-mono text-[0.65625rem] text-on-surface-variant">{{
              steps.result
            }}</span>
            Resultado
            <span class="text-[0.6875rem] font-normal text-danger">Obligatorio</span>
          </h2>
          <BaseRadioCards
            class="mt-3"
            label="Resultado"
            layout="stacked"
            :columns="4"
            :options="RESULT_OPTIONS"
            :model-value="result"
            :error="fieldError('result')"
            @update:model-value="result = $event as ReportResult"
          />
        </section>

        <section
          class="rounded-lg border border-hairline bg-surface px-4.5 py-4"
          aria-labelledby="duration-step"
        >
          <h2 id="duration-step" class="flex items-baseline gap-2 text-[0.84375rem] font-semibold">
            <span class="tabular font-mono text-[0.65625rem] text-on-surface-variant">{{
              steps.duration
            }}</span>
            Duración
            <span class="text-[0.6875rem] font-normal text-on-surface-variant">Opcional</span>
          </h2>
          <div class="mt-3 flex items-end gap-2">
            <BaseInput
              id="report-minutes"
              :model-value="minutes"
              type="text"
              label="Min"
              placeholder="00"
              inputmode="numeric"
              maxlength="3"
              mono
              @beforeinput="allowDigitsOnly"
              @update:model-value="minutes = digitsOnly($event)"
            />
            <span class="pb-2.5 font-mono text-on-surface-variant" aria-hidden="true">:</span>
            <BaseInput
              id="report-seconds"
              :model-value="seconds"
              type="text"
              label="Seg"
              placeholder="00"
              inputmode="numeric"
              maxlength="2"
              mono
              @beforeinput="allowDigitsOnly"
              @update:model-value="seconds = digitsOnly($event)"
            />
          </div>
          <p
            class="mt-2 text-[0.6875rem]"
            :class="
              durationProblem || fieldError('review_duration')
                ? 'text-danger'
                : 'text-on-surface-variant'
            "
          >
            {{
              durationProblem ||
              fieldError('review_duration') ||
              'Déjalo vacío si no lo cronometraste.'
            }}
          </p>
        </section>
      </div>

      <!-- Kept in the form column: in the aside these land after the submit button on phones. -->
      <div
        v-if="firstError"
        role="alert"
        class="flex gap-2.5 rounded-lg border border-danger/40 bg-danger/8 px-3.75 py-3.25"
      >
        <i
          class="bi bi-exclamation-triangle-fill mt-0.5 text-[0.8125rem] text-danger"
          aria-hidden="true"
        />
        <div>
          <p class="text-[0.78125rem] font-semibold text-danger">{{ firstError.message }}</p>
          <p v-if="firstError.hint" class="mt-1 text-[0.71875rem] text-on-surface-variant">
            {{ firstError.hint }}
          </p>
        </div>
      </div>

      <div
        v-if="form.serviceUnavailable"
        role="alert"
        class="flex gap-2.5 rounded-lg border border-hairline bg-surface px-3.75 py-3.25"
      >
        <i
          class="bi bi-wifi-off mt-0.5 text-[0.8125rem] text-on-surface-variant"
          aria-hidden="true"
        />
        <div>
          <p class="text-[0.78125rem] font-semibold">No se guardó nada, inténtalo de nuevo</p>
          <p class="mt-1 text-[0.71875rem] text-on-surface-variant">
            El servicio no está disponible ahora mismo. Tu intento sigue en el formulario.
          </p>
          <BaseButton
            class="mt-2.5"
            variant="ghost"
            size="sm"
            icon="bi-arrow-clockwise"
            icon-position="leading"
            :loading="form.saving"
            @click="submit"
          >
            Reintentar
          </BaseButton>
        </div>
      </div>

      <AlertMessage v-if="form.error" :message="form.error" icon="bi-exclamation-octagon" />

      <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-xs text-on-surface-variant">
          Se guardará como intento de hoy,
          <span class="tabular font-mono">{{ formatDayMonthTime(now) }}</span
          >.
        </p>
        <div class="flex items-center gap-2.5">
          <BaseButton variant="ghost" @click="emit('cancel')">Cancelar</BaseButton>
          <BaseButton
            type="submit"
            icon="bi-check2"
            icon-position="leading"
            :loading="form.saving"
            :disabled="!canSubmit"
          >
            Registrar intento
          </BaseButton>
        </div>
      </div>
    </div>

    <aside class="flex flex-col gap-4 lg:sticky lg:top-6">
      <section
        class="flex flex-col gap-2.75 rounded-lg border border-hairline bg-surface px-4 py-4"
      >
        <h2 class="field-label">Tu intento</h2>
        <p class="text-[0.84375rem] leading-snug font-semibold">
          {{ problem?.problem_name ?? 'Sin problema elegido' }}
        </p>
        <dl class="flex flex-col gap-2 text-[0.78125rem]">
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Dificultad</dt>
            <dd>{{ problem?.difficulty ? DIFFICULTY_LABEL[problem.difficulty] : '—' }}</dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Patrón</dt>
            <dd class="text-right" :class="selectedPattern ? '' : 'text-on-surface-variant'">
              {{ selectedPattern?.pattern_name ?? 'Sin elegir' }}
            </dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Resultado</dt>
            <dd :class="result ? '' : 'text-on-surface-variant'">
              {{ result ? RESULT_LABEL[result] : 'Sin elegir' }}
            </dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Duración</dt>
            <dd class="tabular font-mono">{{ clock(reviewDuration) }}</dd>
          </div>
        </dl>
      </section>
    </aside>
  </form>
</template>
