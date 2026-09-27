<script setup lang="ts">
withDefaults(
  defineProps<{
    modelValue?: boolean
    label?: string
    disabled?: boolean
    id?: string
  }>(),
  { modelValue: false, disabled: false },
)
defineEmits<{ 'update:modelValue': [value: boolean] }>()
</script>

<template>
  <label
    class="flex min-h-11 cursor-pointer select-none items-center gap-2 sm:min-h-0"
    :class="{ 'cursor-not-allowed opacity-60': disabled }"
  >
    <button
      :id="id"
      type="button"
      role="switch"
      :aria-checked="modelValue"
      :disabled="disabled"
      class="focus-ring relative h-5 w-9 shrink-0 rounded-full border border-hairline transition-colors"
      :class="modelValue ? 'bg-primary' : 'bg-surface-2'"
      @click="$emit('update:modelValue', !modelValue)"
    >
      <span
        class="absolute left-0.5 top-0.5 h-3.5 w-3.5 rounded-full bg-white shadow transition-transform duration-150"
        :class="{ 'translate-x-4': modelValue }"
      />
    </button>
    <span v-if="label" class="text-xs text-on-surface-variant">{{ label }}</span>
  </label>
</template>
