<script setup lang="ts">
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseSegmented from '@/shared/components/ui/BaseSegmented.vue'
import type { SegmentedOption } from '@/shared/components/ui/types'
import type { CalendarView } from '@/features/schedule/types/schedule'

defineProps<{ view: CalendarView; monthLabel: string }>()

const emit = defineEmits<{
  prev: []
  next: []
  today: []
  'update:view': [view: CalendarView]
}>()

const VIEWS: SegmentedOption[] = [
  { value: 'month', label: 'Mes' },
  { value: 'agenda', label: 'Agenda' },
]

function setView(value: string | number | null) {
  emit('update:view', value === 'agenda' ? 'agenda' : 'month')
}
</script>

<template>
  <div
    class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-hairline bg-surface card-depth px-4 py-3"
  >
    <div v-if="view === 'month'" class="flex items-center gap-3 max-sm:w-full">
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-chevron-left"
        icon-only
        label="Mes anterior"
        @click="emit('prev')"
      />
      <span
        class="min-w-0 flex-1 text-center text-sm font-semibold tracking-tight sm:min-w-38 sm:flex-none"
        aria-live="polite"
      >
        {{ monthLabel }}
      </span>
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-chevron-right"
        icon-only
        label="Mes siguiente"
        @click="emit('next')"
      />
      <BaseButton variant="ghost" size="sm" @click="emit('today')">Hoy</BaseButton>
    </div>
    <span v-else class="text-sm font-semibold tracking-tight">Todos tus repasos</span>

    <div class="w-full sm:w-44">
      <BaseSegmented
        label="Vista del calendario"
        plain
        hide-label
        :options="VIEWS"
        :model-value="view"
        @update:model-value="setView"
      />
    </div>
  </div>
</template>
