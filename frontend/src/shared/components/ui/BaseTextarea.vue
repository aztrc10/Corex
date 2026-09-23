<script setup lang="ts">
defineOptions({
  inheritAttrs: false,
})

withDefaults(
  defineProps<{
    modelValue?: string | null
    label?: string
    error?: string
    hint?: string
    placeholder?: string
    rows?: number
    disabled?: boolean
    required?: boolean
    id?: string
    name?: string
  }>(),
  { rows: 3, disabled: false, required: false },
)
defineEmits<{ 'update:modelValue': [value: string] }>()
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <label v-if="label" :for="id" class="field-label">{{ label }}</label>
    <textarea
      :id="id"
      :name="name"
      :rows="rows"
      :placeholder="placeholder"
      :value="modelValue ?? ''"
      :disabled="disabled"
      :required="required"
      v-bind="$attrs"
      class="focus-ring w-full resize-none rounded-md border bg-surface px-3 py-2.5 text-base leading-relaxed text-on-surface transition placeholder:text-on-surface-variant/60 disabled:cursor-not-allowed disabled:opacity-60 sm:text-xs"
      :class="error ? 'border-danger' : 'border-hairline hover:border-hairline-hover'"
      @input="$emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
    />
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-[0.65rem] leading-relaxed text-on-surface-variant">
      {{ hint }}
    </p>
  </div>
</template>
