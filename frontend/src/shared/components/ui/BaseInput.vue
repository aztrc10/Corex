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
    hint?: string
    placeholder?: string
    prefix?: string
    icon?: string
    mono?: boolean
    disabled?: boolean
    required?: boolean
    autocomplete?: string
    id?: string
    name?: string
  }>(),
  { type: 'text', mono: false, disabled: false, required: false },
)
defineEmits<{ 'update:modelValue': [value: string] }>()
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <label v-if="label" :for="id" class="field-label">{{ label }}</label>
    <div
      class="focus-ring-within flex items-center gap-2 rounded-md border bg-surface px-3 transition"
      :class="[
        error ? 'border-danger' : 'border-hairline hover:border-hairline-hover',
        { 'cursor-not-allowed opacity-60': disabled },
      ]"
    >
      <i
        v-if="icon"
        :class="['bi', icon, 'shrink-0 text-xs text-on-surface-variant/70']"
        aria-hidden="true"
      />
      <span
        v-if="prefix"
        class="shrink-0 select-none text-xs text-on-surface-variant/80"
        aria-hidden="true"
        >{{ prefix }}</span
      >
      <!-- 16px on phones: Safari iOS zooms the viewport into any focused control below it. -->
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
        class="w-full min-w-0 border-0 bg-transparent py-3 text-base text-on-surface outline-none placeholder:text-on-surface-variant/60 disabled:cursor-not-allowed sm:py-2.5 sm:text-xs"
        :class="mono ? 'font-mono' : ''"
        @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
      />
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-[0.65rem] leading-relaxed text-on-surface-variant">
      {{ hint }}
    </p>
  </div>
</template>
