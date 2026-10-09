<script setup lang="ts">
import { computed } from 'vue'

import BaseTable from '@/shared/components/data/BaseTable.vue'
import type { TableColumn } from '@/shared/components/data/types'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import type { Problem } from '@/features/admin/types/admin'
import { toDisplayUrl } from '@/features/admin/utils/url'

const props = withDefaults(defineProps<{ problems: Problem[]; showPatterns?: boolean }>(), {
  showPatterns: false,
})

const emit = defineEmits<{ edit: [problem: Problem]; remove: [problem: Problem] }>()

const columns = computed<TableColumn[]>(() => [
  { key: 'problem_name', label: 'Título', maxWidth: '18.75rem' },
  { key: 'difficulty', label: 'Dificultad' },
  ...(props.showPatterns ? [{ key: 'patterns', label: 'Patrones', maxWidth: '15.625rem' }] : []),
  { key: 'url', label: 'Enlace', maxWidth: '15.625rem' },
  { key: 'actions', label: 'Acciones', align: 'right' },
])
</script>

<template>
  <BaseTable
    :columns="columns"
    :rows="problems"
    row-key="id"
    :caption="showPatterns ? 'Catálogo de problemas' : 'Problemas vinculados al patrón'"
    :min-width="showPatterns ? '52.5rem' : '42.5rem'"
  >
    <template #cell-problem_name="{ row }">
      <span class="block truncate font-semibold">{{ row.problem_name }}</span>
      <span class="mt-1 block truncate font-mono text-xs text-on-surface-variant">
        {{ row.slug }}
      </span>
    </template>

    <template #cell-difficulty="{ row }">
      <DifficultyBadge v-if="row.difficulty" :difficulty="row.difficulty" :rating="row.rating" />
      <span v-else class="text-on-surface-variant">—</span>
    </template>

    <template #cell-patterns="{ row }">
      <span v-if="row.patterns?.length" class="flex flex-wrap gap-2">
        <BaseBadge v-for="linked in row.patterns" :key="linked.id" mono>
          T{{ linked.tier }}
        </BaseBadge>
        <span class="truncate text-xs text-on-surface-variant">
          {{ row.patterns.map((linked) => linked.pattern_name).join(' · ') }}
        </span>
      </span>
      <span v-else class="text-on-surface-variant">—</span>
    </template>

    <template #cell-url="{ row }">
      <a
        v-if="row.url"
        :href="row.url"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex max-w-full items-center gap-2 text-xs text-primary transition hover:underline"
      >
        <i class="bi bi-box-arrow-up-right shrink-0 text-micro" aria-hidden="true" />
        <span class="truncate">{{ toDisplayUrl(row.url) }}</span>
      </a>
      <span v-else class="text-on-surface-variant">—</span>
    </template>

    <template #cell-actions="{ row }">
      <div class="flex justify-end gap-2">
        <BaseButton
          icon-only
          variant="ghost"
          icon="bi-pencil"
          :label="`Editar ${row.problem_name}`"
          @click="emit('edit', row)"
        />
        <BaseButton
          icon-only
          variant="ghost"
          tone="danger"
          icon="bi-trash3"
          :label="`Eliminar ${row.problem_name}`"
          @click="emit('remove', row)"
        />
      </div>
    </template>

    <template #footer>
      <slot name="footer" />
    </template>
  </BaseTable>
</template>
