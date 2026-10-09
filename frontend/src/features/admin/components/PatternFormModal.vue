<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import BaseTextarea from '@/shared/components/ui/BaseTextarea.vue'
import { TIER_SEGMENTS, TRACK_SEGMENTS } from '@/features/admin/types/admin'
import type { Pattern, PatternPayload, Tier } from '@/features/admin/types/admin'
import type { ValidationErrors } from 'types/api'
import type { PatternTrack } from 'types/memory'

const props = withDefaults(
  defineProps<{
    open: boolean
    /** null creates, a pattern edits. */
    model?: Pattern | null
    saving?: boolean
    fieldErrors?: ValidationErrors
    generalError?: string
  }>(),
  { model: null, saving: false, fieldErrors: () => ({}), generalError: '' },
)

const emit = defineEmits<{ submit: [payload: PatternPayload]; close: [] }>()

const FIELDS = ['pattern_name', 'tier', 'track', 'description', 'sort_order'] as const

const form = reactive({
  pattern_name: '',
  tier: null as Tier | null,
  track: 'both' as PatternTrack,
  description: '',
  sort_order: '',
})

const localError = ref('')
// Field errors the user has already started correcting, hidden until the next response.
const dismissed = ref<string[]>([])

const isEdit = computed(() => props.model !== null)

const visibleErrorCount = computed(() => FIELDS.filter((field) => fieldError(field) !== '').length)

const banner = computed(() => {
  if (localError.value) return localError.value
  if (visibleErrorCount.value > 0) return 'Revisa los campos marcados.'

  return props.generalError
})

function fieldError(field: string): string {
  if (dismissed.value.includes(field)) return ''

  return props.fieldErrors?.[field]?.[0] ?? ''
}

function touch(field: string) {
  if (!dismissed.value.includes(field)) dismissed.value = [...dismissed.value, field]
  localError.value = ''
}

function reset() {
  form.pattern_name = props.model?.pattern_name ?? ''
  form.tier = props.model?.tier ?? null
  form.track = props.model?.track ?? 'both'
  form.description = props.model?.description ?? ''
  form.sort_order = props.model?.sort_order == null ? '' : String(props.model.sort_order)
  localError.value = ''
  dismissed.value = []
}

watch(
  () => props.open,
  (open) => open && reset(),
  { immediate: true },
)
// A fresh response from the API makes every error relevant again.
watch(
  () => props.fieldErrors,
  () => (dismissed.value = []),
)

function setTier(value: string | number | null) {
  form.tier = value === null ? null : (Number(value) as Tier)
  touch('tier')
}

function setTrack(value: string | number | null) {
  form.track = (value ?? 'both') as PatternTrack
  touch('track')
}

function currentValues(): Required<PatternPayload> {
  return {
    pattern_name: form.pattern_name.trim(),
    tier: (form.tier ?? 1) as Tier,
    track: form.track,
    description: form.description.trim() || null,
    sort_order: form.sort_order.trim() === '' ? null : Number(form.sort_order),
  }
}

function submit() {
  localError.value = ''

  if (!form.pattern_name.trim()) {
    localError.value = 'El nombre del patrón es obligatorio.'

    return
  }
  if (form.tier === null) {
    localError.value = 'El tier es obligatorio.'

    return
  }

  const values = currentValues()
  const original = props.model

  if (!original) {
    emit('submit', values)

    return
  }

  // PATCH is partial: only send what actually changed.
  const payload: PatternPayload = {}
  if (values.pattern_name !== original.pattern_name) payload.pattern_name = values.pattern_name
  if (values.tier !== original.tier) payload.tier = values.tier
  if (values.track !== original.track) payload.track = values.track
  if (values.description !== (original.description ?? null))
    payload.description = values.description
  if (values.sort_order !== (original.sort_order ?? null)) payload.sort_order = values.sort_order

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
    :title="isEdit ? 'Editar patrón' : 'Nuevo patrón'"
    :subtitle="
      isEdit ? `Editando «${model?.pattern_name}»` : 'El slug se genera a partir del nombre.'
    "
    @close="emit('close')"
  >
    <form id="pattern-form" class="flex flex-col gap-4" novalidate @submit.prevent="submit">
      <AlertMessage v-if="banner" :message="banner" />

      <BaseInput
        id="pattern-name"
        v-model="form.pattern_name"
        label="Nombre del patrón *"
        placeholder="p. ej. Sliding Window"
        maxlength="100"
        required
        hint="Máx. 100 caracteres · debe ser único"
        :error="fieldError('pattern_name')"
        @update:model-value="touch('pattern_name')"
      />

      <div class="grid gap-4 sm:grid-cols-2">
        <BaseSegmented
          label="Tier *"
          mono
          :options="TIER_SEGMENTS"
          :model-value="form.tier"
          :error="fieldError('tier')"
          @update:model-value="setTier"
        />

        <BaseInput
          id="pattern-sort-order"
          v-model="form.sort_order"
          label="Orden"
          type="number"
          min="0"
          step="1"
          mono
          placeholder="0"
          :error="fieldError('sort_order')"
          @update:model-value="touch('sort_order')"
        />
      </div>

      <BaseSegmented
        label="Track"
        hint="Define a quién se le muestra según su objetivo."
        :options="TRACK_SEGMENTS"
        :model-value="form.track"
        :error="fieldError('track')"
        @update:model-value="setTrack"
      />

      <BaseTextarea
        id="pattern-description"
        v-model="form.description"
        label="Descripción"
        placeholder="Qué resuelve este patrón."
        :error="fieldError('description')"
        @update:model-value="touch('description')"
      />
    </form>

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="saving" @click="emit('close')">
        Cancelar
      </BaseButton>
      <BaseButton type="submit" form="pattern-form" size="sm" :loading="saving">
        {{ isEdit ? 'Guardar cambios' : 'Guardar patrón' }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
