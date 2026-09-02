<script setup lang="ts">
defineProps<{
  modelValue?: string | number
  label?: string
  type?: string
  error?: string
  placeholder?: string
}>()
defineEmits<{ 'update:modelValue': [value: string] }>()
</script>

<template>
  <div class="mb-4">
    <label v-if="label" class="mb-1 block text-sm font-medium text-app-fg">{{ label }}</label>
    <input
      :type="type ?? 'text'"
      :placeholder="placeholder"
      :value="modelValue"
      class="w-full rounded-lg border bg-app-surface px-3 py-2 text-app-fg outline-none transition focus:ring-2 focus:ring-app-primary/40"
      :class="error ? 'border-app-danger' : 'border-app-border focus:border-app-primary'"
      @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
    />
    <p v-if="error" class="mt-1 text-sm text-app-danger">{{ error }}</p>
  </div>
</template>
