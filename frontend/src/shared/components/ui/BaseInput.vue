<script setup lang="ts">
defineOptions({
  inheritAttrs: false,
})

withDefaults(
  defineProps<{
    modelValue?: string | number
    label?: string
    type?: string
    error?: string
    placeholder?: string
    prefix?: string
    disabled?: boolean
    required?: boolean
    autocomplete?: string
    id?: string
    name?: string
  }>(),
  { type: 'text', disabled: false, required: false },
)
defineEmits<{ 'update:modelValue': [value: string] }>()
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <label v-if="label" :for="id" class="field-label">{{ label }}</label>
    <div class="relative flex items-center">
      <span
        v-if="prefix"
        class="pointer-events-none absolute left-3 text-xs text-on-surface-variant"
        >{{ prefix }}</span
      >
      <input
        :id="id"
        :name="name"
        :type="type"
        :placeholder="placeholder"
        :value="modelValue"
        :disabled="disabled"
        :required="required"
        :autocomplete="autocomplete"
        v-bind="$attrs"
        class="focus-ring w-full rounded-md border bg-surface py-2.5 text-xs text-on-surface transition placeholder:text-on-surface-variant/60 disabled:cursor-not-allowed disabled:opacity-60"
        :class="[
          error ? 'border-danger' : 'border-hairline hover:border-hairline-hover',
          prefix ? 'pl-7 pr-3' : 'px-3',
        ]"
        @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
      />
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
  </div>
</template>
