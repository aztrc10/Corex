<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import type { Pattern } from '@/features/admin/types/admin'
import type { ValidationErrors } from 'types/api'

const CYCLE_MESSAGE = 'Eso crearía un ciclo de prerequisitos.'

const props = withDefaults(
  defineProps<{
    open: boolean
    /** The pattern whose prerequisites are being edited. */
    pattern: Pattern | null
    candidates: Pattern[]
    assignedIds: number[]
    /** null adds a prerequisite; a pattern replaces that prerequisite. */
    current?: Pattern | null
    saving?: boolean
    fieldErrors?: ValidationErrors
    generalError?: string
  }>(),
  { current: null, saving: false, fieldErrors: () => ({}), generalError: '' },
)

const emit = defineEmits<{ submit: [prerequisiteId: number]; close: [] }>()

const query = ref('')
const selectedId = ref<number | null>(null)
// The selection the server rejected; the error stays visible until it changes.
const rejectedId = ref<number | null>(null)

const isReplace = computed(() => props.current !== null)
const patternName = computed(() => props.pattern?.pattern_name ?? '')

const fieldError = computed(() => props.fieldErrors?.prerequisite_pattern_id?.[0] ?? '')
const showFieldError = computed(
  () =>
    fieldError.value !== '' && selectedId.value !== null && selectedId.value === rejectedId.value,
)
const isCycle = computed(() => showFieldError.value && fieldError.value === CYCLE_MESSAGE)

const selected = computed(() => props.candidates.find((c) => c.id === selectedId.value) ?? null)

const filtered = computed(() => {
  const term = query.value.trim().toLowerCase()
  if (!term) return props.candidates

  return props.candidates.filter(
    (c) => c.pattern_name.toLowerCase().includes(term) || c.slug.includes(term),
  )
})

const subtitle = computed(() => {
  if (isCycle.value) return 'Selección rechazada: crearía un ciclo.'
  if (isReplace.value) return `«${patternName.value}» pasará a requerir el patrón que elijas.`

  return `Elige el patrón que conviene dominar antes de «${patternName.value}».`
})

watch(
  () => props.open,
  (open) => {
    if (!open) return
    query.value = ''
    selectedId.value = null
    rejectedId.value = null
  },
)

// A fresh 422 pins the error to the selection that caused it.
watch(
  () => props.fieldErrors,
  () => {
    if (fieldError.value) rejectedId.value = selectedId.value
  },
)

function blockReason(candidate: Pattern): string {
  if (candidate.id === props.pattern?.id) return 'este patrón'
  if (candidate.id === props.current?.id) return 'actual'
  if (props.assignedIds.includes(candidate.id)) return 'ya asignado'

  return ''
}

function choose(candidate: Pattern) {
  if (blockReason(candidate)) return
  selectedId.value = candidate.id
}

function submit() {
  if (selectedId.value === null || showFieldError.value) return
  emit('submit', selectedId.value)
}
</script>

<template>
  <BaseModal
    :open="open"
    :title="isReplace ? 'Reemplazar prerrequisito' : 'Agregar prerrequisito'"
    :subtitle="subtitle"
    @close="emit('close')"
  >
    <div class="flex flex-col gap-3.5">
      <AlertMessage
        v-if="showFieldError"
        :message="fieldError"
        :icon="isCycle ? 'bi-arrow-repeat' : 'bi-exclamation-octagon'"
      />
      <AlertMessage
        v-else-if="generalError"
        :message="generalError"
        icon="bi-exclamation-octagon"
      />

      <div
        v-if="current"
        class="flex items-center gap-3 rounded-lg border border-hairline bg-on-surface/5 px-3 py-2.5"
      >
        <div class="min-w-0 flex-1">
          <p class="field-label mb-1">Actual</p>
          <p class="truncate text-[0.78125rem] font-semibold">{{ current.pattern_name }}</p>
          <p class="truncate font-mono text-[0.625rem] text-on-surface-variant">
            {{ current.slug }}
          </p>
        </div>
        <i
          class="bi bi-arrow-right shrink-0 text-[0.8125rem] text-on-surface-variant"
          aria-hidden="true"
        />
        <div class="min-w-0 flex-1">
          <p class="field-label mb-1 text-primary-accent!">Nuevo</p>
          <p class="truncate text-[0.78125rem] font-semibold">
            {{ selected?.pattern_name ?? '—' }}
          </p>
          <p class="truncate font-mono text-[0.625rem] text-on-surface-variant">
            {{ selected?.slug ?? 'elige un patrón' }}
          </p>
        </div>
      </div>

      <BaseInput
        id="prerequisite-search"
        v-model="query"
        type="search"
        icon="bi-search"
        :label="isReplace ? 'Buscar el nuevo patrón' : 'Buscar patrón'"
        placeholder="p. ej. binary"
      />

      <div
        class="overflow-hidden rounded-lg border"
        :class="showFieldError ? 'border-danger' : 'border-hairline'"
      >
        <div role="radiogroup" aria-label="Patrones disponibles" class="max-h-64 overflow-y-auto">
          <button
            v-for="candidate in filtered"
            :key="candidate.id"
            type="button"
            role="radio"
            :aria-checked="selectedId === candidate.id"
            :disabled="blockReason(candidate) !== ''"
            class="flex w-full items-center gap-3 border-b border-hairline px-3 py-2.5 text-left transition last:border-b-0 disabled:cursor-not-allowed disabled:opacity-45"
            :class="
              selectedId === candidate.id
                ? showFieldError
                  ? 'bg-danger/8'
                  : 'bg-primary/8'
                : 'hover:bg-surface-2'
            "
            @click="choose(candidate)"
          >
            <span
              class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded border"
              :class="
                selectedId === candidate.id
                  ? showFieldError
                    ? 'border-danger bg-danger text-on-danger'
                    : 'border-primary bg-primary text-on-primary'
                  : 'border-hairline-hover'
              "
            >
              <i
                v-if="selectedId === candidate.id || blockReason(candidate) === 'ya asignado'"
                class="bi bi-check-lg text-[0.5625rem]"
                aria-hidden="true"
              />
              <i
                v-else-if="blockReason(candidate) === 'este patrón'"
                class="bi bi-slash-lg text-[0.5625rem]"
                aria-hidden="true"
              />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-[0.78125rem] font-semibold">
                {{ candidate.pattern_name }}
              </span>
              <span class="mt-0.5 block truncate font-mono text-[0.625rem] text-on-surface-variant">
                {{ candidate.slug }}
              </span>
            </span>
            <span v-if="blockReason(candidate)" class="text-[0.625rem] text-on-surface-variant">
              {{ blockReason(candidate) }}
            </span>
            <BaseBadge mono>T{{ candidate.tier }}</BaseBadge>
          </button>
          <p
            v-if="filtered.length === 0"
            class="px-3 py-4 text-center text-xs text-on-surface-variant"
          >
            Ningún patrón coincide con la búsqueda.
          </p>
        </div>
        <p
          class="border-t border-hairline bg-surface-2 px-3 py-2 text-[0.65rem] text-on-surface-variant"
        >
          {{
            isReplace
              ? 'Solo cambia el patrón vinculado; no hay más campos que editar.'
              : 'El propio patrón y los ya asignados aparecen bloqueados.'
          }}
        </p>
      </div>

      <p
        v-if="isCycle && selected"
        class="text-[0.6875rem] leading-relaxed text-on-surface-variant"
      >
        «{{ selected.pattern_name }}» ya requiere «{{ patternName }}», de forma directa o a través
        de otro patrón. Elige otro patrón o retira antes ese vínculo.
      </p>
    </div>

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="saving" @click="emit('close')">
        Cancelar
      </BaseButton>
      <BaseButton
        size="sm"
        :loading="saving"
        :disabled="selectedId === null || showFieldError"
        @click="submit"
      >
        {{ isReplace ? 'Reemplazar' : 'Agregar prerrequisito' }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
