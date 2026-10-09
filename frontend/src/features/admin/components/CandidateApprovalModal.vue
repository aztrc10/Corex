<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import BaseTextarea from '@/shared/components/ui/BaseTextarea.vue'
import { plural } from '@/shared/utils/format'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import { DIFFICULTY_OPTIONS } from '@/features/admin/types/admin'
import type {
  CandidateApprovalPayload,
  Difficulty,
  Pattern,
  ProblemCandidate,
} from '@/features/admin/types/admin'
import type { ValidationErrors } from 'types/api'

const props = withDefaults(
  defineProps<{
    open: boolean
    candidate: ProblemCandidate | null
    patternOptions: Pattern[]
    saving?: boolean
    fieldErrors?: ValidationErrors
    generalError?: string
  }>(),
  { saving: false, fieldErrors: () => ({}), generalError: '' },
)

const emit = defineEmits<{ submit: [payload: CandidateApprovalPayload]; close: [] }>()

const form = reactive({
  problem_name: '',
  pattern_ids: [] as number[],
  difficulty: null as Difficulty | null,
  rating: '',
  description: '',
})
const localError = ref('')

/** Only Codeforces and AtCoder rate their problems. */
const ratedJudge = computed(
  () => props.candidate?.platform === 'codeforces' || props.candidate?.platform === 'atcoder',
)

const ratingHint = computed(() =>
  props.candidate?.suggested_rating == null
    ? 'Opcional · nadie lo reportó; puedes escribirlo tú.'
    : `Opcional · mediana de lo que reportaron los usuarios: ${props.candidate.suggested_rating}. Confírmalo en el juez.`,
)

/** Votes per pattern id, to show next to every option. */
const votes = computed(
  () => new Map(props.candidate?.votes.map((vote) => [vote.pattern.id, vote.votes]) ?? []),
)

/**
 * The voted patterns first, most voted on top; the rest keep the catalog order. The voted ones come
 * from the candidate itself, so the preselection is always on screen, even if the catalog failed to
 * load.
 */
const orderedPatterns = computed(() => {
  const voted = props.candidate?.votes.map((vote) => vote.pattern) ?? []
  const votedIds = new Set(voted.map((pattern) => pattern.id))

  return [...voted, ...props.patternOptions.filter((option) => !votedIds.has(option.id))]
})

function fieldError(field: string): string {
  if (props.fieldErrors?.[field]?.[0]) return props.fieldErrors[field][0]

  const indexed = Object.keys(props.fieldErrors ?? {}).find((key) => key.startsWith(`${field}.`))

  return indexed ? (props.fieldErrors[indexed]?.[0] ?? '') : ''
}

const banner = computed(() => localError.value || props.generalError)

/** Starts from what the reporters said: their most used name and the most voted pattern(s). */
function reset() {
  const top = props.candidate?.votes[0]?.votes ?? 0

  form.problem_name = props.candidate?.suggested_name ?? ''
  form.pattern_ids =
    props.candidate?.votes.filter((vote) => vote.votes === top).map((vote) => vote.pattern.id) ?? []
  form.difficulty = null
  form.rating = props.candidate?.suggested_rating == null ? '' : String(props.candidate.suggested_rating)
  form.description = ''
  localError.value = ''
}

watch(
  () => props.open,
  (open) => open && reset(),
  { immediate: true },
)

function togglePattern(id: number) {
  form.pattern_ids = form.pattern_ids.includes(id)
    ? form.pattern_ids.filter((current) => current !== id)
    : [...form.pattern_ids, id]
}

function submit() {
  localError.value = ''
  if (!form.problem_name.trim()) {
    localError.value = 'El título del problema es obligatorio.'
    return
  }
  if (form.pattern_ids.length === 0) {
    localError.value = 'Selecciona al menos un patrón.'
    return
  }
  const rating = form.rating.trim() === '' ? null : Number(form.rating)
  if (rating !== null && !(Number.isInteger(rating) && rating >= 0 && rating <= 4000)) {
    localError.value = 'El rating debe ser un número entero entre 0 y 4000.'
    return
  }

  emit('submit', {
    problem_name: form.problem_name.trim(),
    pattern_ids: form.pattern_ids,
    difficulty: form.difficulty,
    rating,
    description: form.description.trim() || null,
  })
}
</script>

<template>
  <BaseModal
    :open="open"
    title="Aprobar candidato"
    :subtitle="
      candidate
        ? `${PLATFORM_LABEL[candidate.platform]} ${candidate.external_id} · lo reportaron ${candidate.reporters} ${plural(candidate.reporters, 'usuario', 'usuarios')}`
        : ''
    "
    @close="emit('close')"
  >
    <form id="candidate-form" class="flex flex-col gap-4" novalidate @submit.prevent="submit">
      <AlertMessage v-if="banner" :message="banner" />

      <p v-if="candidate" class="text-xs text-on-surface-variant">
        Se agregará al catálogo con el link
        <a
          :href="candidate.url"
          target="_blank"
          rel="noopener noreferrer"
          class="font-mono break-all text-primary-accent hover:underline"
          >{{ candidate.url }}</a
        >, y los reportes de los usuarios pasarán a este problema.
      </p>

      <BaseInput
        id="candidate-name"
        v-model="form.problem_name"
        label="Título del problema *"
        maxlength="150"
        required
        hint="Máx. 150 caracteres · debe ser único en el catálogo"
        :error="fieldError('problem_name')"
      />

      <fieldset class="flex flex-col gap-2">
        <legend class="field-label">Patrones vinculados *</legend>
        <div
          class="flex max-h-48 flex-col gap-1 overflow-y-auto rounded-md border p-2"
          :class="fieldError('pattern_ids') ? 'border-danger' : 'border-hairline'"
        >
          <label
            v-for="option in orderedPatterns"
            :key="option.id"
            class="flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1 text-xs transition hover:bg-surface-2"
          >
            <input
              type="checkbox"
              class="focus-ring h-3.5 w-3.5 shrink-0 accent-primary"
              :checked="form.pattern_ids.includes(option.id)"
              @change="togglePattern(option.id)"
            />
            <span class="tabular font-mono text-xs text-on-surface-variant">
              T{{ option.tier }}
            </span>
            <span class="truncate">{{ option.pattern_name }}</span>
            <span
              v-if="votes.get(option.id)"
              class="tabular ml-auto font-mono text-xs text-on-surface-variant"
            >
              {{ votes.get(option.id) }} {{ plural(votes.get(option.id) ?? 0, 'voto', 'votos') }}
            </span>
          </label>
        </div>
        <p v-if="fieldError('pattern_ids')" class="text-xs text-danger">
          {{ fieldError('pattern_ids') }}
        </p>
        <p v-else class="text-xs leading-relaxed text-on-surface-variant">
          Los votos son cuántos usuarios lo practicaron bajo cada patrón.
        </p>
      </fieldset>

      <BaseSegmented
        label="Dificultad"
        nullable
        :options="DIFFICULTY_OPTIONS"
        :model-value="form.difficulty"
        :error="fieldError('difficulty')"
        hint="Opcional · vuelve a pulsar la opción activa para dejarla sin definir"
        @update:model-value="
          form.difficulty = $event === null ? null : (String($event) as Difficulty)
        "
      />

      <BaseInput
        v-if="ratedJudge"
        id="candidate-rating"
        v-model="form.rating"
        label="Rating del juez"
        type="number"
        inputmode="numeric"
        min="0"
        max="4000"
        step="1"
        mono
        placeholder="1600"
        :hint="ratingHint"
        :error="fieldError('rating')"
      />

      <BaseTextarea
        id="candidate-description"
        v-model="form.description"
        label="Descripción"
        placeholder="Qué pide el problema."
        :error="fieldError('description')"
      />
    </form>

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="saving" @click="emit('close')">
        Cancelar
      </BaseButton>
      <BaseButton type="submit" form="candidate-form" size="sm" :loading="saving">
        Aprobar y agregar
      </BaseButton>
    </template>
  </BaseModal>
</template>
