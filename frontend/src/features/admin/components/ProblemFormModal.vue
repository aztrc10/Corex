<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import BaseTextarea from '@/shared/components/ui/BaseTextarea.vue'
import { DIFFICULTY_OPTIONS } from '@/features/admin/types/admin'
import type { Difficulty, Pattern, Problem, ProblemPayload } from '@/features/admin/types/admin'
import { toApiUrl, toDisplayUrl } from '@/features/admin/utils/url'
import type { ValidationErrors } from 'types/api'

const props = withDefaults(
  defineProps<{
    open: boolean
    /** null creates, a problem edits. */
    model?: Problem | null
    patternSlug?: string
    /** When given, the modal asks which patterns to link (catalog scope). */
    patternOptions?: Pattern[]
    saving?: boolean
    fieldErrors?: ValidationErrors
    generalError?: string
  }>(),
  {
    model: null,
    patternSlug: '',
    patternOptions: () => [],
    saving: false,
    fieldErrors: () => ({}),
    generalError: '',
  },
)

const emit = defineEmits<{ submit: [payload: ProblemPayload]; close: [] }>()

const FIELDS = ['problem_name', 'pattern_ids', 'difficulty', 'rating', 'url', 'description'] as const

const form = reactive({
  problem_name: '',
  pattern_ids: [] as number[],
  difficulty: null as Difficulty | null,
  rating: '',
  url: '',
  description: '',
})

const localError = ref('')
const dismissed = ref<string[]>([])

const isEdit = computed(() => props.model !== null)
const showPatternPicker = computed(() => !isEdit.value && props.patternOptions.length > 0)

const visibleErrorCount = computed(() => FIELDS.filter((field) => fieldError(field) !== '').length)

const banner = computed(() => {
  if (localError.value) return localError.value
  if (visibleErrorCount.value > 0) return 'Revisa los campos marcados.'

  return props.generalError
})

function fieldError(field: string): string {
  if (dismissed.value.includes(field)) return ''
  if (props.fieldErrors?.[field]?.[0]) return props.fieldErrors[field][0]

  // Array fields come back keyed per index, e.g. `pattern_ids.0`.
  const indexed = Object.keys(props.fieldErrors ?? {}).find((key) => key.startsWith(`${field}.`))

  return indexed ? (props.fieldErrors[indexed]?.[0] ?? '') : ''
}

function touch(field: string) {
  if (!dismissed.value.includes(field)) dismissed.value = [...dismissed.value, field]
  localError.value = ''
}

function reset() {
  form.problem_name = props.model?.problem_name ?? ''
  form.pattern_ids = props.model?.patterns?.map((pattern) => pattern.id) ?? []
  form.difficulty = props.model?.difficulty ?? null
  form.rating = props.model?.rating == null ? '' : String(props.model.rating)
  form.url = toDisplayUrl(props.model?.url)
  form.description = props.model?.description ?? ''
  localError.value = ''
  dismissed.value = []
}

watch(
  () => props.open,
  (open) => open && reset(),
  { immediate: true },
)
watch(
  () => props.fieldErrors,
  () => (dismissed.value = []),
)

function togglePattern(id: number) {
  form.pattern_ids = form.pattern_ids.includes(id)
    ? form.pattern_ids.filter((current) => current !== id)
    : [...form.pattern_ids, id]
  touch('pattern_ids')
}

function setDifficulty(value: string | number | null) {
  form.difficulty = value === null ? null : (String(value) as Difficulty)
  touch('difficulty')
}

type ProblemFormValues = Required<Omit<ProblemPayload, 'pattern_ids'>>

function currentValues(): ProblemFormValues {
  return {
    problem_name: form.problem_name.trim(),
    url: toApiUrl(form.url),
    description: form.description.trim() || null,
    difficulty: form.difficulty,
    rating: form.rating.trim() === '' ? null : Number(form.rating),
  }
}

function submit() {
  localError.value = ''

  if (!form.problem_name.trim()) {
    localError.value = 'El título del problema es obligatorio.'

    return
  }
  if (showPatternPicker.value && form.pattern_ids.length === 0) {
    localError.value = 'Selecciona al menos un patrón.'

    return
  }

  const values = currentValues()
  const original = props.model

  if (!original) {
    emit('submit', showPatternPicker.value ? { ...values, pattern_ids: form.pattern_ids } : values)

    return
  }

  // PATCH is partial: only send what actually changed.
  const payload: ProblemPayload = {}
  if (values.problem_name !== original.problem_name) payload.problem_name = values.problem_name
  if (values.url !== (original.url ?? null)) payload.url = values.url
  if (values.description !== (original.description ?? null))
    payload.description = values.description
  if (values.difficulty !== (original.difficulty ?? null)) payload.difficulty = values.difficulty
  if (values.rating !== (original.rating ?? null)) payload.rating = values.rating

  if (Object.keys(payload).length === 0) {
    emit('close')

    return
  }

  emit('submit', payload)
}
</script>

<template>
  <BaseModal
    :open="open"
    :title="isEdit ? 'Editar problema' : 'Nuevo problema'"
    :subtitle="
      isEdit
        ? `Editando «${model?.problem_name}»`
        : `Se vinculará a ${patternSlug}. El slug se genera del título.`
    "
    @close="emit('close')"
  >
    <form id="problem-form" class="flex flex-col gap-4" novalidate @submit.prevent="submit">
      <AlertMessage v-if="banner" :message="banner" />

      <BaseInput
        id="problem-name"
        v-model="form.problem_name"
        label="Título del problema *"
        placeholder="p. ej. Valid Parentheses"
        maxlength="150"
        required
        hint="Máx. 150 caracteres · debe ser único en el catálogo"
        :error="fieldError('problem_name')"
        @update:model-value="touch('problem_name')"
      />

      <fieldset v-if="showPatternPicker" class="flex flex-col gap-2">
        <legend class="field-label">Patrones vinculados *</legend>
        <div
          class="flex max-h-40 flex-col gap-1 overflow-y-auto rounded-md border p-2"
          :class="fieldError('pattern_ids') ? 'border-danger' : 'border-hairline'"
        >
          <label
            v-for="option in patternOptions"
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
          </label>
        </div>
        <p v-if="fieldError('pattern_ids')" class="text-xs text-danger">
          {{ fieldError('pattern_ids') }}
        </p>
        <p v-else class="text-xs leading-relaxed text-on-surface-variant">
          Un problema puede pertenecer a varios patrones.
        </p>
      </fieldset>

      <BaseSegmented
        label="Dificultad"
        nullable
        :options="DIFFICULTY_OPTIONS"
        :model-value="form.difficulty"
        :error="fieldError('difficulty')"
        hint="Opcional · vuelve a pulsar la opción activa para dejarla sin definir"
        @update:model-value="setDifficulty"
      />

      <BaseInput
        id="problem-url"
        v-model="form.url"
        label="Enlace"
        prefix="https://"
        mono
        maxlength="255"
        placeholder="leetcode.com/problems/valid-parentheses/"
        :error="fieldError('url')"
        @update:model-value="touch('url')"
      />

      <BaseInput
        id="problem-rating"
        v-model="form.rating"
        label="Rating del juez"
        type="number"
        inputmode="numeric"
        min="0"
        max="4000"
        step="1"
        mono
        placeholder="1600"
        hint="Opcional · el rating de Codeforces o la estimación de AtCoder Problems"
        :error="fieldError('rating')"
        @update:model-value="touch('rating')"
      />

      <BaseTextarea
        id="problem-description"
        v-model="form.description"
        label="Descripción"
        placeholder="Qué pide el problema."
        :error="fieldError('description')"
        @update:model-value="touch('description')"
      />
    </form>

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="saving" @click="emit('close')">
        Cancelar
      </BaseButton>
      <BaseButton type="submit" form="problem-form" size="sm" :loading="saving">
        {{ isEdit ? 'Guardar cambios' : 'Crear y vincular' }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
