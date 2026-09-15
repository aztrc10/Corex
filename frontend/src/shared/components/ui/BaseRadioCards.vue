<script setup lang="ts">
import { uid } from '@/shared/utils/uid'
import type { RadioCardOption } from '@/shared/components/ui/types'

withDefaults(
  defineProps<{
    modelValue?: string | number | null
    options: RadioCardOption[]
    /** Accessible name of the group. */
    label: string
    /** `inline`: check mark, label and meta in a row. `stacked`: icon over label and description. */
    layout?: 'inline' | 'stacked'
    columns?: 2 | 4
    error?: string
  }>(),
  { modelValue: null, layout: 'inline', columns: 2, error: '' },
)

const emit = defineEmits<{ 'update:modelValue': [value: string | number] }>()

// Native radios sharing a name give arrow-key navigation and screen reader semantics for free.
const name = uid('radio-cards')
</script>

<template>
  <fieldset class="flex flex-col gap-2" :aria-invalid="error ? 'true' : undefined">
    <legend class="sr-only">{{ label }}</legend>
    <div
      class="grid gap-2.5"
      :class="columns === 4 ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-1 sm:grid-cols-2'"
    >
      <label
        v-for="option in options"
        :key="option.value"
        class="focus-ring-within flex cursor-pointer rounded-lg border transition"
        :class="[
          layout === 'stacked'
            ? 'flex-col items-center justify-center gap-1.25 px-2 py-3 text-center'
            : 'items-center gap-2.5 px-3.25 py-2.75',
          modelValue === option.value
            ? 'border-primary bg-primary/8 text-primary-accent'
            : error
              ? 'border-danger bg-canvas text-on-surface-variant'
              : 'border-hairline bg-canvas text-on-surface-variant hover:border-hairline-hover',
        ]"
      >
        <input
          type="radio"
          class="sr-only"
          :name="name"
          :value="option.value"
          :checked="modelValue === option.value"
          @change="emit('update:modelValue', option.value)"
        />
        <i v-if="option.icon" :class="['bi', option.icon, 'text-sm']" aria-hidden="true" />
        <span
          v-else
          class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full border"
          :class="
            modelValue === option.value
              ? 'border-primary bg-primary text-on-primary'
              : 'border-hairline-hover'
          "
          aria-hidden="true"
        >
          <i v-if="modelValue === option.value" class="bi bi-check-lg text-[0.53125rem]" />
        </span>
        <span
          class="text-[0.8125rem] font-semibold"
          :class="layout === 'inline' && modelValue !== option.value ? 'text-on-surface' : ''"
        >
          {{ option.label }}
        </span>
        <span v-if="option.description" class="text-[0.65625rem] leading-snug">
          {{ option.description }}
        </span>
        <span
          v-if="option.meta"
          class="tabular ml-auto font-mono text-[0.65625rem] text-on-surface-variant"
        >
          {{ option.meta }}
        </span>
      </label>
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
  </fieldset>
</template>
