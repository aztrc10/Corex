<script setup lang="ts">
import { useRouter } from 'vue-router'

import BaseTable from '@/shared/components/data/BaseTable.vue'
import type { TableColumn } from '@/shared/components/data/types'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import type { Pattern } from '@/features/admin/types/admin'
import { TRACK_LABEL } from '@/shared/utils/track'

defineProps<{ patterns: Pattern[] }>()

const emit = defineEmits<{ edit: [pattern: Pattern]; remove: [pattern: Pattern] }>()

const router = useRouter()

const columns: TableColumn[] = [
  { key: 'pattern_name', label: 'Nombre' },
  { key: 'tier', label: 'Tier' },
  { key: 'track', label: 'Track', muted: true },
  { key: 'description', label: 'Descripción', muted: true, truncate: true, maxWidth: '18.125rem' },
  { key: 'problems_per_pattern', label: 'Problemas', align: 'right', mono: true },
  { key: 'sort_order', label: 'Orden', align: 'right', mono: true, muted: true },
  { key: 'actions', label: 'Acciones', align: 'right' },
]
</script>

<template>
  <BaseTable :columns="columns" :rows="patterns" row-key="id" caption="Catálogo de patrones">
    <template #cell-pattern_name="{ row }">
      <RouterLink
        :to="{ name: 'admin.pattern.problems', params: { pattern: row.slug } }"
        class="font-semibold transition hover:text-primary"
      >
        {{ row.pattern_name }}
      </RouterLink>
      <span class="mt-1 block font-mono text-xs text-on-surface-variant">
        {{ row.slug }}
      </span>
    </template>

    <template #cell-tier="{ row }">
      <BaseBadge mono>T{{ row.tier }}</BaseBadge>
    </template>

    <template #cell-track="{ row }">{{ TRACK_LABEL[row.track] }}</template>

    <template #cell-problems_per_pattern="{ row }">{{ row.problems_per_pattern ?? 0 }}</template>

    <template #cell-actions="{ row }">
      <div class="flex justify-end gap-2">
        <BaseButton
          icon-only
          variant="ghost"
          icon="bi-diagram-2"
          :label="`Prerrequisitos de ${row.pattern_name}`"
          @click="
            router.push({ name: 'admin.pattern.prerequisites', params: { pattern: row.slug } })
          "
        />
        <BaseButton
          icon-only
          variant="ghost"
          icon="bi-pencil"
          :label="`Editar ${row.pattern_name}`"
          @click="emit('edit', row)"
        />
        <BaseButton
          icon-only
          variant="ghost"
          tone="danger"
          icon="bi-trash3"
          :label="`Eliminar ${row.pattern_name}`"
          @click="emit('remove', row)"
        />
      </div>
    </template>

    <template #footer>
      <slot name="footer" />
    </template>
  </BaseTable>
</template>
