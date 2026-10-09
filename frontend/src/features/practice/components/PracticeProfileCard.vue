<script setup lang="ts">
import { computed, ref } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import { plural } from '@/shared/utils/format'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import { inGoal } from '@/shared/utils/practice'
import KnownPatternsPicker from '@/features/practice/components/KnownPatternsPicker.vue'
import PracticeProfileForm from '@/features/practice/components/PracticeProfileForm.vue'
import { usePracticeStore } from '@/features/practice/stores/practiceStore'
import {
  GOAL_LABEL,
  LEVEL_LABEL,
  RATED_JUDGES,
  type PracticeAnswers,
} from '@/features/practice/types/practice'
import { useRoadmapStore } from '@/features/roadmap/stores/roadmapStore'

const practice = usePracticeStore()
const roadmap = useRoadmapStore()

const editing = ref<'profile' | 'known' | null>(null)
const known = ref<number[]>([])
const saved = ref('')

const profile = computed(() => practice.profile)

const ratings = computed(() =>
  RATED_JUDGES.flatMap((judge) => {
    const rating = profile.value?.ratings[judge]

    return rating === undefined ? [] : [`${PLATFORM_LABEL[judge]} ${rating}`]
  }),
)

const goalNodes = computed(() =>
  roadmap.nodes.filter((node) => inGoal(node.track, profile.value?.goal)),
)

function open(what: 'profile' | 'known') {
  practice.clearErrors()
  saved.value = ''
  known.value = [...(profile.value?.known_pattern_ids ?? [])]
  if (what === 'known' && roadmap.status !== 'ok') roadmap.load()
  editing.value = what
}

async function save(answers: PracticeAnswers, knownIds: number[], message: string) {
  if (await practice.save({ ...answers, known_pattern_ids: knownIds })) {
    editing.value = null
    saved.value = message
  }
}

function saveProfile(answers: PracticeAnswers) {
  save(answers, profile.value?.known_pattern_ids ?? [], 'Perfil de práctica guardado.')
}

function saveKnown() {
  if (!profile.value) return

  const { goal, level, platforms, ratings } = profile.value
  save({ goal, level, platforms, ratings }, known.value, 'Patrones que dominas guardados.')
}
</script>

<template>
  <BaseCard>
    <div class="mb-4 flex items-center justify-between gap-3">
      <h2 class="text-base font-semibold text-on-surface">Perfil de práctica</h2>
      <BaseButton variant="ghost" size="sm" icon="bi-pencil" icon-position="leading" @click="open('profile')">
        Editar perfil
      </BaseButton>
    </div>

    <dl v-if="profile" class="flex flex-col border-t border-hairline text-ui">
      <div class="flex items-center justify-between gap-4 border-b border-hairline py-3">
        <dt class="text-xs text-on-surface-variant">Objetivo</dt>
        <dd class="text-right text-on-surface">{{ GOAL_LABEL[profile.goal] }}</dd>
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
      <div class="flex items-center justify-between gap-4 py-3">
        <dt class="text-xs text-on-surface-variant">Patrones que dominas</dt>
        <dd class="flex items-center gap-3 text-on-surface">
          <span class="tabular whitespace-nowrap">
            {{ profile.known_pattern_ids.length }}
            {{ plural(profile.known_pattern_ids.length, 'patrón', 'patrones') }}
          </span>
          <BaseButton
            variant="ghost"
            size="sm"
            aria-label="Elegir los patrones que dominas"
            @click="open('known')"
          >
            Elegir
          </BaseButton>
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
    :open="editing === 'profile'"
    title="Editar perfil de práctica"
    subtitle="Cambia lo que ves y lo que te sugerimos; tu memoria no cambia."
    @close="editing = null"
  >
    <PracticeProfileForm
      form-id="practice-profile-edit"
      :initial="profile"
      :field-errors="practice.fieldErrors"
      :general-error="practice.error"
      @submit="saveProfile"
    />

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="practice.saving" @click="editing = null">
        Cancelar
      </BaseButton>
      <BaseButton type="submit" form="practice-profile-edit" size="sm" :loading="practice.saving">
        Guardar cambios
      </BaseButton>
    </template>
  </BaseModal>

  <BaseModal
    :open="editing === 'known'"
    title="Patrones que ya dominas"
    subtitle="Te pediremos comprobarlos poco a poco, cada uno con un problema."
    @close="editing = null"
  >
    <AlertMessage v-if="practice.error" :message="practice.error" class="mb-4" />
    <p v-if="roadmap.status === 'loading' && roadmap.nodes.length === 0" role="status" class="text-ui text-on-surface-variant">
      Cargando los patrones…
    </p>
    <AlertMessage v-else-if="roadmap.status === 'error'" :message="roadmap.error" />
    <KnownPatternsPicker v-else v-model="known" :nodes="goalNodes" />

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="practice.saving" @click="editing = null">
        Cancelar
      </BaseButton>
      <BaseButton size="sm" :loading="practice.saving" @click="saveKnown">
        Guardar {{ known.length }} {{ plural(known.length, 'patrón', 'patrones') }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
