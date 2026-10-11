<script setup lang="ts">
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import { JUDGES } from '@/features/practice/types/practice'
import type { PracticeJudge } from 'types/practice'

// Native checkboxes, styled like BaseRadioCards: the same card, a square mark instead of a dot,
// because several judges may be picked at once.
const props = withDefaults(
  defineProps<{ modelValue: PracticeJudge[]; label: string; error?: string }>(),
  { error: '' },
)

const emit = defineEmits<{ 'update:modelValue': [value: PracticeJudge[]] }>()

function toggle(judge: PracticeJudge) {
  const picked = props.modelValue.includes(judge)

  emit(
    'update:modelValue',
    JUDGES.filter((candidate) => (candidate === judge ? !picked : props.modelValue.includes(candidate))),
  )
}
</script>

<template>
  <fieldset class="flex flex-col gap-2" :aria-invalid="error ? 'true' : undefined">
    <legend class="sr-only">{{ label }}</legend>
    <!-- Sized by the room it gets, not the screen: the account modal is narrow on a wide screen. -->
    <div class="@container">
      <div class="grid grid-cols-2 gap-3 @xl:grid-cols-4">
        <label
          v-for="judge in JUDGES"
          :key="judge"
          class="focus-ring-within flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border px-3 py-3 transition-[color,background-color,border-color] duration-150 ease-out"
          :class="
            modelValue.includes(judge)
              ? 'border-primary bg-primary/8 text-primary-accent'
              : error
                ? 'border-danger bg-canvas text-on-surface'
                : 'border-hairline bg-canvas text-on-surface hover:border-hairline-hover'
          "
        >
          <input
            type="checkbox"
            class="sr-only"
            :value="judge"
            :checked="modelValue.includes(judge)"
            @change="toggle(judge)"
          />
          <span
            class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm border"
            :class="
              modelValue.includes(judge)
                ? 'border-primary bg-primary text-on-primary'
                : 'border-hairline-hover'
            "
            aria-hidden="true"
          >
            <i v-if="modelValue.includes(judge)" class="bi bi-check-lg text-micro" />
          </span>
          <span class="text-ui font-semibold">{{ PLATFORM_LABEL[judge] }}</span>
        </label>
      </div>
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
  </fieldset>
</template>
