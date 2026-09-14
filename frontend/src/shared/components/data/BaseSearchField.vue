<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'

import BaseInput from '@/shared/components/ui/BaseInput.vue'

const props = withDefaults(
  defineProps<{
    modelValue: string
    label: string
    id: string
    placeholder?: string
    delay?: number
  }>(),
  { placeholder: '', delay: 300 },
)

const emit = defineEmits<{ 'update:modelValue': [value: string] }>()

const draft = ref(props.modelValue)
let timer: ReturnType<typeof setTimeout> | undefined
let syncing = false

// Mirror an external reset (clearing filters) without echoing it back as a search.
watch(
  () => props.modelValue,
  (value) => {
    if (value === draft.value) return

    syncing = true
    draft.value = value
  },
)

watch(draft, (value) => {
  if (syncing) {
    syncing = false

    return
  }

  clearTimeout(timer)
  timer = setTimeout(() => emit('update:modelValue', value.trim()), props.delay)
})

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <BaseInput
    :id="id"
    v-model="draft"
    type="search"
    icon="bi-search"
    :label="label"
    :placeholder="placeholder"
  />
</template>
