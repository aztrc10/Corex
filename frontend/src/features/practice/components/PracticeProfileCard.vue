<script setup lang="ts">
import { computed, ref } from 'vue'

import ConfirmDialog from '@/shared/components/feedback/ConfirmDialog.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import { daysUntilDate, formatCalendarDate } from '@/shared/utils/date'
import { plural } from '@/shared/utils/format'
import { tierLabel } from '@/shared/utils/tier'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import { upcomingInterview } from '@/shared/utils/practice'
import PracticeProfileForm from '@/features/practice/components/PracticeProfileForm.vue'
import { usePracticeStore } from '@/features/practice/stores/practiceStore'
import { changeNotice, confirmsChange } from '@/features/practice/utils/practice'
import {
  GOAL_LABEL,
  LEVEL_LABEL,
  RATED_JUDGES,
  type PracticeAnswers,
} from '@/features/practice/types/practice'
import type { PracticeProfile } from 'types/practice'

const practice = usePracticeStore()

const editing = ref(false)
/** Answers that change the goal or drop the interview date, held while the user confirms them. */
const pendingChange = ref<PracticeAnswers | null>(null)
/** What the edit form starts from: the saved profile, or the answers a cancelled confirm kept. */
const editFrom = ref<PracticeProfile | null>(null)
const saved = ref('')

const profile = computed(() => practice.profile)

const ratings = computed(() =>
  RATED_JUDGES.flatMap((judge) => {
    const rating = profile.value?.ratings[judge]

    return rating === undefined ? [] : [`${PLATFORM_LABEL[judge]} ${rating}`]
  }),
)

/** "12 de noviembre · en 35 días", while the interview is still ahead. */
const interview = computed(() => {
  const date = upcomingInterview(profile.value)
  if (!date) return null

  const days = daysUntilDate(date, new Date())

  return `${formatCalendarDate(date)} · ${days === 1 ? 'mañana' : `en ${days} días`}`
})

const changesGoal = computed(
  () => pendingChange.value !== null && pendingChange.value.goal !== profile.value?.goal,
)

const changeText = computed(() =>
  pendingChange.value && profile.value ? changeNotice(profile.value, pendingChange.value) : '',
)

function open() {
  practice.clearErrors()
  editFrom.value = null
  saved.value = ''
  editing.value = true
}

/** The patterns declared at setup travel unchanged: they are chosen once and never added to. */
async function save(answers: PracticeAnswers) {
  const done = await practice.save({
    ...answers,
    known_pattern_ids: profile.value?.known_pattern_ids ?? [],
  })
  if (done) {
    editing.value = false
    saved.value = 'Perfil de práctica guardado.'
  }

  return done
}

/** Changing the goal, or clearing the interview date, is confirmed first, saying what goes and what stays. */
function saveProfile(answers: PracticeAnswers) {
  if (confirmsChange(profile.value, answers)) {
    pendingChange.value = answers
    editing.value = false

    return
  }

  save(answers)
}

async function confirmChange() {
  const answers = pendingChange.value
  if (!answers) return

  pendingChange.value = null
  // A refused save goes back to the form, with the answers and the errors on it.
  if (!(await save(answers))) backToForm(answers)
}

function backToForm(answers: PracticeAnswers) {
  editFrom.value = { ...answers, known_pattern_ids: profile.value?.known_pattern_ids ?? [] }
  pendingChange.value = null
  editing.value = true
}
</script>

<template>
  <BaseCard data-tour="practice-profile">
    <div class="mb-4 flex items-center justify-between gap-3">
      <h2 class="text-base font-semibold text-on-surface">Perfil de práctica</h2>
      <BaseButton variant="ghost" size="sm" icon="bi-pencil" icon-position="leading" @click="open">
        Editar perfil
      </BaseButton>
    </div>

    <dl v-if="profile" class="flex flex-col border-t border-hairline text-ui">
      <div class="flex items-center justify-between gap-4 border-b border-hairline py-3">
        <dt class="text-xs text-on-surface-variant">Objetivo</dt>
        <dd class="text-right text-on-surface">{{ GOAL_LABEL[profile.goal] }}</dd>
      </div>
      <div
        v-if="interview"
        class="flex items-center justify-between gap-4 border-b border-hairline py-3"
      >
        <dt class="text-xs text-on-surface-variant">Entrevista</dt>
        <dd class="text-right text-on-surface">{{ interview }}</dd>
      </div>
      <div
        v-if="profile.goal === 'competitive' && profile.target_tier"
        class="flex items-center justify-between gap-4 border-b border-hairline py-3"
      >
        <dt class="text-xs text-on-surface-variant">Meta</dt>
        <dd class="text-right text-on-surface">Hasta {{ tierLabel(profile.target_tier) }}</dd>
      </div>
      <div class="flex items-center justify-between gap-4 border-b border-hairline py-3">
        <dt class="text-xs text-on-surface-variant">Nivel</dt>
        <dd class="text-right text-on-surface">{{ LEVEL_LABEL[profile.level] }}</dd>
      </div>
      <div class="flex items-center justify-between gap-4 border-b border-hairline py-3">
        <dt class="text-xs text-on-surface-variant">Jueces</dt>
        <dd class="text-right text-on-surface">
          {{ profile.platforms.map((judge) => PLATFORM_LABEL[judge]).join(', ') }}
        </dd>
      </div>
      <div
        v-if="ratings.length > 0"
        class="flex items-center justify-between gap-4 border-b border-hairline py-3"
      >
        <dt class="text-xs text-on-surface-variant">Rating</dt>
        <dd class="tabular text-right font-mono text-on-surface">{{ ratings.join(' · ') }}</dd>
      </div>
      <div class="flex items-start justify-between gap-4 py-3">
        <dt class="text-xs text-on-surface-variant">Patrones que dominas</dt>
        <dd class="flex flex-col items-end gap-0.5 text-right text-on-surface">
          <span class="tabular whitespace-nowrap">
            {{ profile.known_pattern_ids.length }}
            {{ plural(profile.known_pattern_ids.length, 'patrón', 'patrones') }}
          </span>
          <span class="text-xs text-on-surface-variant">Se eligen al configurar tu práctica</span>
        </dd>
      </div>
    </dl>
    <p v-else class="text-ui text-on-surface-variant">Aún no configuras tu práctica.</p>

    <p v-if="saved" role="status" class="mt-3 flex items-center gap-2 text-xs text-success">
      <i class="bi bi-check-circle" aria-hidden="true" />
      {{ saved }}
    </p>
  </BaseCard>

  <BaseModal
    :open="editing"
    title="Editar perfil de práctica"
    subtitle="Cambia lo que ves y lo que te sugerimos; tu memoria no cambia."
    @close="editing = false"
  >
    <PracticeProfileForm
      form-id="practice-profile-edit"
      :initial="editFrom ?? profile"
      :field-errors="practice.fieldErrors"
      :general-error="practice.error"
      @submit="saveProfile"
    />

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="practice.saving" @click="editing = false">
        Cancelar
      </BaseButton>
      <BaseButton type="submit" form="practice-profile-edit" size="sm" :loading="practice.saving">
        Guardar cambios
      </BaseButton>
    </template>
  </BaseModal>

  <ConfirmDialog
    :open="pendingChange !== null"
    :title="
      changesGoal && pendingChange
        ? `¿Cambiar a ${GOAL_LABEL[pendingChange.goal]}?`
        : '¿Quitar la fecha de tu entrevista?'
    "
    :icon="changesGoal ? 'bi-arrow-left-right' : 'bi-calendar-x'"
    :confirm-label="changesGoal ? 'Cambiar de modo' : 'Quitar la fecha'"
    :description="changeText"
    :loading="practice.saving"
    @confirm="confirmChange"
    @close="pendingChange && backToForm(pendingChange)"
  />
</template>
