<script setup lang="ts">
import type { SelectOption } from '@/shared/components/ui/types'

withDefaults(
  defineProps<{
    modelValue?: string | number
    label?: string
    options?: SelectOption[]
    placeholder?: string
    error?: string
    hint?: string
    disabled?: boolean
    id?: string
    name?: string
  }>(),
  { options: () => [], disabled: false },
)
defineEmits<{ 'update:modelValue': [value: string] }>()
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <label v-if="label" :for="id" class="field-label">{{ label }}</label>
    <div class="relative flex items-center">
      <select
        :id="id"
        :name="name"
        :value="modelValue"
        :disabled="disabled"
        class="focus-ring w-full appearance-none rounded-md border bg-surface py-3 pl-3 pr-8 text-base text-on-surface transition disabled:cursor-not-allowed disabled:opacity-60 sm:py-2.5 sm:text-xs"
        :class="error ? 'border-danger' : 'border-hairline hover:border-hairline-hover'"
        @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
      >
        <option v-if="placeholder" value="">{{ placeholder }}</option>
        <option v-for="opt in options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
      </select>
      <i
        class="bi bi-chevron-down pointer-events-none absolute right-3 text-[0.625rem] text-on-surface-variant"
        aria-hidden="true"
      />
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-[0.65rem] leading-relaxed text-on-surface-variant">
      {{ hint }}
    </p>
  </div>
</template>
