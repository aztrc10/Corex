<script setup lang="ts">
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'

withDefaults(
  defineProps<{
    rows?: number
    message?: string
  }>(),
  { rows: 4, message: 'Cargando…' },
)
</script>

<template>
  <div
    role="status"
    aria-live="polite"
    class="overflow-hidden rounded-lg border border-hairline bg-surface"
  >
    <div class="flex gap-4 border-b border-hairline bg-surface-2 px-4 py-3">
      <BaseSkeleton width="4.375rem" intensity="strong" />
      <BaseSkeleton width="2rem" intensity="strong" />
      <BaseSkeleton width="7.5rem" intensity="strong" />
      <BaseSkeleton width="3.75rem" intensity="strong" class="ml-auto" />
    </div>

    <div
      v-for="row in rows"
      :key="row"
      class="flex items-center gap-4 border-b border-hairline px-4 py-4"
    >
      <div class="flex w-45 shrink-0 flex-col gap-1.5">
        <BaseSkeleton width="8.125rem" height="0.5625rem" />
        <BaseSkeleton width="5.125rem" height="0.4375rem" />
      </div>
      <BaseSkeleton width="1.875rem" height="1.375rem" rounded="md" />
      <BaseSkeleton height="0.5625rem" class="max-w-75 flex-1" />
      <div class="ml-auto flex gap-2">
        <BaseSkeleton width="1.875rem" height="1.875rem" rounded="md" />
        <BaseSkeleton width="1.875rem" height="1.875rem" rounded="md" />
      </div>
    </div>

    <p
      class="flex items-center gap-2 bg-surface-2 px-4 py-3 text-[0.6875rem] text-on-surface-variant"
    >
      <i class="bi bi-arrow-repeat" aria-hidden="true" />{{ message }}
    </p>
  </div>
</template>
