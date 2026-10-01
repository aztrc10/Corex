<script setup lang="ts">
import { computed, ref, useId } from 'vue';

const revealed = ref(false);
defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(
  defineProps<{
    modelValue?: string | number;
    label?: string;
    type?: string;
    error?: string;
    hint?: string;
    placeholder?: string;
    prefix?: string;
    icon?: string;
    mono?: boolean;
    disabled?: boolean;
    required?: boolean;
    autocomplete?: string;
    id?: string;
    name?: string;
    revealable?: boolean;
    /** `lg` is the 44px auth-screen field on the `field` well, with a sentence-case label. */
    size?: 'md' | 'lg';
  }>(),
  { type: 'text', mono: false, disabled: false, required: false, revealable: false, size: 'md' },
);
const generatedId = useId();
const inputId = computed(() => props.id ?? generatedId);

defineEmits<{ 'update:modelValue': [value: string] }>();
defineSlots<{ 'label-action'?: () => unknown; default?: () => unknown }>();
</script>

<template>
  <div class="flex flex-col gap-2">
    <div v-if="label" class="flex items-center justify-between gap-3">
      <label
        :for="inputId"
        :class="size === 'lg' ? 'text-xs font-medium text-on-surface-variant' : 'field-label'"
        >{{ label }}</label
      >
      <slot name="label-action" />
    </div>
    <div
      class="focus-ring-within flex items-center gap-2 border transition-colors"
      :class="[
        size === 'lg'
          ? 'h-11 rounded-lg bg-field px-3.5'
          : 'min-h-12 rounded-md bg-surface px-3 sm:min-h-10',
        error
          ? 'border-danger'
          : size === 'lg'
            ? 'border-hairline-hover'
            : 'border-hairline hover:border-hairline-hover',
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
        class="shrink-0 select-none font-mono text-xs text-on-surface-muted"
        aria-hidden="true"
        >{{ prefix }}</span
      >
      <!-- 16px on phones: Safari iOS zooms the viewport into any focused control below it. -->
      <input
        :id="inputId"
        :name="name"
        :type="revealable && type === 'password' && revealed ? 'text' : type"
        :placeholder="placeholder"
        :value="modelValue"
        :disabled="disabled"
        :required="required"
        :autocomplete="autocomplete"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined"
        v-bind="$attrs"
        class="w-full min-w-0 self-stretch border-0 bg-transparent py-2 text-base text-on-surface outline-none disabled:cursor-not-allowed"
        :class="[
          mono ? 'font-mono' : '',
          size === 'lg'
            ? 'placeholder:text-on-surface-muted sm:text-sm'
            : 'placeholder:text-on-surface-variant/60 sm:text-ui',
        ]"
        @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
      />
      <button
        v-if="revealable && type === 'password'"
        type="button"
        class="focus-ring inline-flex shrink-0 items-center justify-center rounded-md transition-colors hover:text-on-surface"
        :class="
          size === 'lg'
            ? 'touch-target -mr-1.5 size-8 text-on-surface-muted'
            : '-mr-2 h-11 w-11 text-on-surface-variant'
        "
        :aria-label="revealed ? 'Ocultar contraseña' : 'Mostrar contraseña'"
        :aria-pressed="revealed"
        :disabled="disabled"
        @click="revealed = !revealed"
      >
        <span class="relative grid place-items-center" aria-hidden="true">
          <i
            class="bi bi-eye-slash absolute transition-[opacity,filter,scale] duration-300 ease-[cubic-bezier(0.2,0,0,1)] motion-reduce:transition-none"
            :class="revealed ? 'scale-100 opacity-100 blur-0' : 'scale-[0.25] opacity-0 blur-[4px]'"
          />
          <i
            class="bi bi-eye transition-[opacity,filter,scale] duration-300 ease-[cubic-bezier(0.2,0,0,1)] motion-reduce:transition-none"
            :class="revealed ? 'scale-[0.25] opacity-0 blur-[4px]' : 'scale-100 opacity-100 blur-0'"
          />
        </span>
      </button>
    </div>
    <slot />
    <p v-if="error" :id="`${inputId}-error`" class="text-xs text-danger">{{ error }}</p>
    <p
      v-else-if="hint"
      :id="`${inputId}-hint`"
      class="text-xs leading-relaxed text-on-surface-variant"
    >
      {{ hint }}
    </p>
  </div>
</template>
