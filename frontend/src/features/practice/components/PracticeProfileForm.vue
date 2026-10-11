<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseRadioCards from '@/shared/components/ui/BaseRadioCards.vue'
import { daysUntilDate, localDateAfter, localDateString } from '@/shared/utils/date'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import { tierNote } from '@/shared/utils/tier'
import JudgeChecklist from '@/features/practice/components/JudgeChecklist.vue'
import { judgesHint } from '@/features/practice/utils/practice'
import {
  DEFAULT_JUDGES,
  GOAL_OPTIONS,
  LEVEL_OPTIONS,
  RATED_JUDGES,
  TARGET_TIERS,
  type PracticeAnswers,
} from '@/features/practice/types/practice'
import type { ValidationErrors } from 'types/api'
import type {
  PracticeGoal,
  PracticeJudge,
  PracticeLevel,
  PracticeProfile,
  RatedJudge,
} from 'types/practice'

const props = withDefaults(
  defineProps<{
    /** The profile to edit; null starts empty. */
    initial?: PracticeProfile | null
    fieldErrors?: ValidationErrors
    generalError?: string
    formId: string
  }>(),
  { initial: null, fieldErrors: () => ({}), generalError: '' },
)

const emit = defineEmits<{ submit: [answers: PracticeAnswers] }>()

const form = reactive({
  goal: null as PracticeGoal | null,
  level: null as PracticeLevel | null,
  platforms: [] as PracticeJudge[],
  ratings: { codeforces: '', atcoder: '' } as Record<RatedJudge, string>,
  /**
   * Each kept while the goal changes, so going to another goal and back loses nothing; sent only
   * under the goal it belongs to (`interview`, `competitive`).
   */
  interviewDate: '',
  targetTier: null as number | null,
})

const today = new Date()
/** The interview must be after today and at most a year away, as the API checks. */
const earliestInterview = localDateAfter(today, 1)
const latestInterview = (() => {
  const [year, rest] = [Number(localDateString(today).slice(0, 4)), localDateString(today).slice(4)]

  return `${year + 1}${rest}`
})()

/** Until the user picks their own judges, each goal preselects where it is usually practised. */
const judgesTouched = ref(false)
const localErrors = ref<Record<string, string>>({})

function reset() {
  form.goal = props.initial?.goal ?? null
  form.level = props.initial?.level ?? null
  form.platforms = [...(props.initial?.platforms ?? [])]
  form.ratings.codeforces = String(props.initial?.ratings.codeforces ?? '')
  form.ratings.atcoder = String(props.initial?.ratings.atcoder ?? '')
  form.interviewDate = props.initial?.interview_date ?? ''
  form.targetTier = props.initial?.target_tier ?? null
  judgesTouched.value = props.initial !== null
  localErrors.value = {}
}

watch(() => props.initial, reset, { immediate: true })

const ratedPicked = computed(() => RATED_JUDGES.filter((judge) => form.platforms.includes(judge)))

const hintForJudges = computed(() => judgesHint(form.goal, form.platforms))

/** Each target with the rough rating it stands for on the rated judges the user picked. */
const targetOptions = computed(() =>
  TARGET_TIERS.map(({ tier, description, ratings }) => {
    const equivalent = ratedPicked.value
      .map((judge) => `${PLATFORM_LABEL[judge]} ${ratings[judge]}`)
      .join(' · ')

    return {
      value: tier,
      label: `Hasta ${tierNote(tier)}`,
      meta: `Tier ${tier}`,
      description: equivalent ? `${description} Equivale a ${equivalent}.` : description,
    }
  }),
)

function fieldError(field: string): string {
  if (localErrors.value[field]) return localErrors.value[field]

  const match = Object.keys(props.fieldErrors).find(
    (key) => key === field || key.startsWith(`${field}.`),
  )

  return match ? (props.fieldErrors[match]?.[0] ?? '') : ''
}

const banner = computed(() => {
  if (Object.keys(localErrors.value).length > 0) return 'Revisa las preguntas marcadas.'

  return props.generalError
})

function setGoal(value: string | number) {
  form.goal = value as PracticeGoal
  delete localErrors.value.goal
  if (!judgesTouched.value) form.platforms = [...DEFAULT_JUDGES[form.goal]]
}

function setLevel(value: string | number) {
  form.level = value as PracticeLevel
  delete localErrors.value.level
}

function setJudges(value: PracticeJudge[]) {
  form.platforms = value
  judgesTouched.value = true
  delete localErrors.value.platforms
}

function parseRating(judge: RatedJudge): number | null | 'invalid' {
  const raw = form.ratings[judge].trim()
  if (raw === '') return null

  const value = Number(raw)

  return Number.isInteger(value) && value >= 0 && value <= 4000 ? value : 'invalid'
}

function submit() {
  const errors: Record<string, string> = {}
  if (!form.goal) errors.goal = 'Elige para qué practicas.'
  if (!form.level) errors.level = 'Elige tu nivel.'
  if (form.platforms.length === 0) errors.platforms = 'Elige al menos un juez en el que practicas.'

  const ratings: PracticeProfile['ratings'] = {}
  for (const judge of ratedPicked.value) {
    const rating = parseRating(judge)
    if (rating === 'invalid') {
      errors[`ratings.${judge}`] = 'Escribe un número entero entre 0 y 4000.'
    } else if (rating !== null) {
      ratings[judge] = rating
    }
  }

  const interviewDate = form.goal === 'interview' && form.interviewDate ? form.interviewDate : null
  const targetTier = form.goal === 'competitive' ? form.targetTier : null
  if (interviewDate && daysUntilDate(interviewDate, new Date()) <= 0) {
    errors.interview_date = 'La fecha de la entrevista debe ser posterior a hoy.'
  }

  localErrors.value = errors
  if (Object.keys(errors).length > 0 || !form.goal || !form.level) return

  emit('submit', {
    goal: form.goal,
    level: form.level,
    platforms: form.platforms,
    ratings,
    ...(interviewDate ? { interview_date: interviewDate } : {}),
    ...(targetTier ? { target_tier: targetTier } : {}),
  })
}
</script>

<template>
  <form :id="formId" class="flex flex-col gap-8" novalidate @submit.prevent="submit">
    <AlertMessage v-if="banner" :message="banner" />

    <section class="flex flex-col gap-3" aria-labelledby="practice-goal-title">
      <h2 id="practice-goal-title" class="text-sm font-semibold text-on-surface">
        ¿Para qué practicas?
      </h2>
      <BaseRadioCards
        label="Para qué practicas"
        :columns="3"
        fit-container
        :options="GOAL_OPTIONS"
        :model-value="form.goal"
        :error="fieldError('goal')"
        @update:model-value="setGoal"
      />
    </section>

    <section
      v-if="form.goal === 'interview'"
      class="flex flex-col gap-3"
      aria-labelledby="practice-interview-title"
    >
      <div class="flex flex-col gap-1">
        <h2 id="practice-interview-title" class="text-sm font-semibold text-on-surface">
          ¿Cuándo es tu entrevista?
          <span class="font-normal text-on-surface-variant">· opcional</span>
        </h2>
        <p class="text-xs text-pretty text-on-surface-variant">
          Tus repasos se acomodan en la última semana antes de esa fecha. Tu progreso no cambia.
        </p>
      </div>
      <div class="sm:max-w-xs">
        <BaseInput
          id="practice-interview-date"
          v-model="form.interviewDate"
          label="Fecha de la entrevista"
          type="date"
          :min="earliestInterview"
          :max="latestInterview"
          :error="fieldError('interview_date')"
          @update:model-value="delete localErrors.interview_date"
        />
      </div>
    </section>

    <section
      v-if="form.goal === 'competitive'"
      class="flex flex-col gap-3"
      aria-labelledby="practice-target-title"
    >
      <div class="flex flex-col gap-1">
        <h2 id="practice-target-title" class="text-sm font-semibold text-on-surface">
          ¿Hasta dónde quieres llegar?
          <span class="font-normal text-on-surface-variant">· opcional</span>
        </h2>
        <p class="text-xs text-pretty text-on-surface-variant">
          Tu objetivo mostrará los patrones hasta ese tier; el resto sigue en «Todo el catálogo».
        </p>
      </div>
      <BaseRadioCards
        label="Hasta dónde quieres llegar"
        fit-container
        :options="targetOptions"
        :model-value="form.targetTier"
        :error="fieldError('target_tier')"
        @update:model-value="form.targetTier = Number($event)"
      />
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="practice-level-title">
      <h2 id="practice-level-title" class="text-sm font-semibold text-on-surface">
        ¿Cuál es tu nivel?
      </h2>
      <BaseRadioCards
        label="Tu nivel"
        :columns="3"
        :options="LEVEL_OPTIONS"
        :model-value="form.level"
        :error="fieldError('level')"
        @update:model-value="setLevel"
      />
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="practice-judges-title">
      <div class="flex flex-col gap-1">
        <h2 id="practice-judges-title" class="text-sm font-semibold text-on-surface">
          ¿En qué jueces practicas?
        </h2>
        <p class="text-xs text-pretty text-on-surface-variant">
          Te sugeriremos problemas de estos primero.
        </p>
      </div>
      <JudgeChecklist
        label="Jueces en los que practicas"
        :model-value="form.platforms"
        :error="fieldError('platforms')"
        @update:model-value="setJudges"
      />
      <p v-if="hintForJudges" class="flex items-start gap-2 text-xs text-pretty text-on-surface-variant">
        <i class="bi bi-info-circle mt-px shrink-0" aria-hidden="true" />
        {{ hintForJudges }}
      </p>
    </section>

    <section
      v-if="ratedPicked.length > 0"
      class="flex flex-col gap-3"
      aria-labelledby="practice-ratings-title"
    >
      <div class="flex flex-col gap-1">
        <h2 id="practice-ratings-title" class="text-sm font-semibold text-on-surface">
          Tu rating <span class="font-normal text-on-surface-variant">· opcional</span>
        </h2>
        <p class="text-xs text-pretty text-on-surface-variant">
          Con él te sugerimos problemas a tu medida en ese juez. Actualízalo en Mi cuenta cuando
          cambie.
        </p>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <BaseInput
          v-for="judge in ratedPicked"
          :id="`practice-rating-${judge}`"
          :key="judge"
          v-model="form.ratings[judge]"
          :label="`Rating en ${PLATFORM_LABEL[judge]}`"
          type="number"
          inputmode="numeric"
          min="0"
          max="4000"
          step="1"
          mono
          :placeholder="judge === 'codeforces' ? '1400' : '1000'"
          :error="fieldError(`ratings.${judge}`)"
          @update:model-value="delete localErrors[`ratings.${judge}`]"
        />
      </div>
    </section>
  </form>
</template>
