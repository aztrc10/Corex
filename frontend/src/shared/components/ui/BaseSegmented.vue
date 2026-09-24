<script setup lang="ts">
import { uid } from '@/shared/utils/uid'
import type { SegmentedOption } from '@/shared/components/ui/types'

const props = withDefaults(
  defineProps<{
    modelValue?: string | number | null
    label?: string
    options: SegmentedOption[]
    /** Allows clearing the selection by clicking the active option. */
    nullable?: boolean
    mono?: boolean
    /** Sentence-case labels at body size, for toolbars. */
    plain?: boolean
    /** Keeps the label for screen readers only. */
    hideLabel?: boolean
    error?: string
    hint?: string
    disabled?: boolean
  }>(),
  {
    modelValue: null,
    nullable: false,
    mono: false,
    plain: false,
    hideLabel: false,
    disabled: false,
  },
)

const emit = defineEmits<{ 'update:modelValue': [value: string | number | null] }>()

const labelId = uid('segmented-label')
const buttons: HTMLButtonElement[] = []

function setButtonRef(el: unknown, index: number) {
  if (el instanceof HTMLButtonElement) {
    buttons[index] = el
  }
}

function select(value: string | number) {
  if (props.disabled) return

  emit('update:modelValue', props.nullable && props.modelValue === value ? null : value)
}

function move(event: KeyboardEvent, index: number) {
  const forward = event.key === 'ArrowRight' || event.key === 'ArrowDown'
  const backward = event.key === 'ArrowLeft' || event.key === 'ArrowUp'
  if ((!forward && !backward) || props.disabled || props.options.length === 0) return

  event.preventDefault()
  const next = (index + (forward ? 1 : -1) + props.options.length) % props.options.length
  const option = props.options[next]
  if (!option) return

  emit('update:modelValue', option.value)
  buttons[next]?.focus()
}
</script>

<template>
  <div class="flex flex-col gap-2">
    <span v-if="label" :id="labelId" :class="hideLabel ? 'sr-only' : 'field-label'">{{
      label
    }}</span>
    <div
      role="radiogroup"
      :aria-labelledby="label ? labelId : undefined"
      :aria-invalid="error ? 'true' : undefined"
      class="flex gap-2"
      :class="{ 'cursor-not-allowed opacity-60': disabled }"
    >
      <button
        v-for="(option, index) in options"
        :key="option.value"
        :ref="(el) => setButtonRef(el, index)"
        type="button"
        role="radio"
        :aria-checked="modelValue === option.value"
        :disabled="disabled"
        :tabindex="modelValue === option.value || (modelValue === null && index === 0) ? 0 : -1"
        class="focus-ring flex-1 rounded-md border text-center transition disabled:cursor-not-allowed"
        :class="[
          plain
            ? 'min-h-11 px-4 py-2 text-xs sm:min-h-0'
            : 'min-h-11 px-2 py-2 text-micro uppercase tracking-[0.08em] sm:min-h-9',
          mono ? 'tabular font-mono text-xs normal-case tracking-normal' : '',
          modelValue === option.value
            ? 'border-primary bg-primary/10 font-semibold text-primary-accent'
            : error
              ? 'border-danger text-on-surface-variant'
              : 'border-hairline text-on-surface-variant hover:border-hairline-hover',
        ]"
        @click="select(option.value)"
        @keydown="move($event, index)"
      >
        {{ option.label }}
      </button>
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-xs leading-relaxed text-on-surface-variant">
      {{ hint }}
    </p>
  </div>
</template>
