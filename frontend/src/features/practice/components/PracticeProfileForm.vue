<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseRadioCards from '@/shared/components/ui/BaseRadioCards.vue'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import JudgeChecklist from '@/features/practice/components/JudgeChecklist.vue'
import {
  DEFAULT_JUDGES,
  GOAL_OPTIONS,
  LEVEL_OPTIONS,
  RATED_JUDGES,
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
})

/** Until the user picks their own judges, each goal preselects where it is usually practised. */
const judgesTouched = ref(false)
const localErrors = ref<Record<string, string>>({})

function reset() {
  form.goal = props.initial?.goal ?? null
  form.level = props.initial?.level ?? null
  form.platforms = [...(props.initial?.platforms ?? [])]
  form.ratings.codeforces = String(props.initial?.ratings.codeforces ?? '')
  form.ratings.atcoder = String(props.initial?.ratings.atcoder ?? '')
  judgesTouched.value = props.initial !== null
  localErrors.value = {}
}

watch(() => props.initial, reset, { immediate: true })

const ratedPicked = computed(() => RATED_JUDGES.filter((judge) => form.platforms.includes(judge)))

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

  localErrors.value = errors
  if (Object.keys(errors).length > 0 || !form.goal || !form.level) return

  emit('submit', { goal: form.goal, level: form.level, platforms: form.platforms, ratings })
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
        :options="GOAL_OPTIONS"
        :model-value="form.goal"
        :error="fieldError('goal')"
        @update:model-value="setGoal"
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
          Si lo tienes, afina la dificultad de lo que te sugerimos en ese juez.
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
