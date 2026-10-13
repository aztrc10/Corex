<script setup lang="ts" generic="K extends string">
import { ref } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import type { ActiveFilter } from '@/shared/components/data/types'

withDefaults(
  defineProps<{
    /** Folds the controls behind a "Filtros" button below md, where they stack full width. */
    collapsible?: boolean
    /** Ties the toggle to the panel it controls; required when `collapsible`. */
    id?: string
    /**
     * The filters in use. They are counted on the toggle and listed under it while the panel is
     * folded, each one removable, so a filter kept from an earlier visit never hides results
     * silently. Any in use also brings "Limpiar filtros".
     */
    active?: ActiveFilter<K>[]
  }>(),
  { collapsible: false, id: 'filter-bar', active: () => [] },
)

const emit = defineEmits<{ remove: [key: K]; clear: [] }>()

const open = ref(false)
</script>

<template>
  <div class="flex flex-col gap-2">
    <div v-if="collapsible" class="flex flex-wrap items-center gap-2 md:hidden">
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-funnel"
        icon-position="leading"
        :aria-expanded="open"
        :aria-controls="id"
        :aria-label="active.length ? `Filtros, ${active.length} en uso` : undefined"
        @click="open = !open"
      >
        {{ active.length ? `Filtros · ${active.length}` : 'Filtros' }}
      </BaseButton>

      <template v-if="!open">
        <button
          v-for="filter in active"
          :key="filter.key"
          type="button"
          class="focus-ring inline-flex h-8 max-w-full items-center gap-2 rounded-md border border-hairline bg-surface px-3 text-xs text-on-surface transition-colors hover:border-hairline-hover max-sm:touch-target"
          :aria-label="`Quitar filtro ${filter.label}`"
          @click="emit('remove', filter.key)"
        >
          <span class="truncate">{{ filter.label }}</span>
          <i class="bi bi-x-lg text-micro text-on-surface-variant" aria-hidden="true" />
        </button>
        <button
          v-if="active.length > 1"
          type="button"
          class="text-xs text-primary-accent hover:underline max-sm:touch-target"
          @click="emit('clear')"
        >
          Limpiar
        </button>
      </template>
    </div>

    <div :id="id" :class="collapsible && !open ? 'max-md:hidden' : ''">
      <div
        class="flex flex-wrap items-end gap-3 rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
      >
        <slot />
        <p
          v-if="$slots.meta || active.length"
          class="self-center text-xs text-on-surface-variant max-sm:w-full sm:ml-auto"
        >
          <slot name="meta" />
          <button
            v-if="active.length"
            type="button"
            class="text-primary-accent hover:underline max-sm:touch-target"
            @click="emit('clear')"
          >
            Limpiar filtros
          </button>
        </p>
      </div>
    </div>
  </div>
</template>
