<script setup lang="ts">
import { ref } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'

withDefaults(
  defineProps<{
    /** Folds the controls behind a "Filtros" button below md, where they stack full width. */
    collapsible?: boolean
    /** Ties the toggle to the panel it controls; required when `collapsible`. */
    id?: string
  }>(),
  { collapsible: false, id: 'filter-bar' },
)

const open = ref(false)
</script>

<template>
  <div class="flex flex-col gap-2">
    <BaseButton
      v-if="collapsible"
      class="self-start md:hidden"
      variant="ghost"
      size="sm"
      icon="bi-funnel"
      icon-position="leading"
      :aria-expanded="open"
      :aria-controls="id"
      @click="open = !open"
    >
      Filtros
    </BaseButton>

    <div :id="id" :class="collapsible && !open ? 'max-md:hidden' : ''">
      <div
        class="flex flex-wrap items-end gap-3 rounded-lg border border-hairline bg-surface px-4 py-3.5"
      >
        <slot />
        <p
          v-if="$slots.meta"
          class="self-center text-[0.6875rem] text-on-surface-variant max-sm:w-full sm:ml-auto"
        >
          <slot name="meta" />
        </p>
      </div>
    </div>
  </div>
</template>
