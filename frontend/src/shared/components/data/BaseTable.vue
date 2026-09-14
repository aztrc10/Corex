<script setup lang="ts" generic="Row extends object">
import type { TableColumn } from '@/shared/components/data/types'

const props = withDefaults(
  defineProps<{
    columns: TableColumn[]
    rows: Row[]
    rowKey: keyof Row
    caption?: string
    minWidth?: string
  }>(),
  { caption: '', minWidth: '47.5rem' },
)

function keyOf(row: Row): string {
  return String(row[props.rowKey])
}

// Fallback content for a column whose slot the consumer did not fill.
function cellValue(row: Row, key: string): string {
  const value = (row as Record<string, unknown>)[key]

  return value === null || value === undefined || value === '' ? '—' : String(value)
}
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-hairline bg-surface">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-[0.8125rem]" :style="{ minWidth }">
        <caption v-if="caption" class="sr-only">
          {{
            caption
          }}
        </caption>
        <thead>
          <tr class="bg-surface-2">
            <th
              v-for="column in columns"
              :key="column.key"
              scope="col"
              class="field-label whitespace-nowrap border-b border-hairline px-3 py-3 first:pl-4 last:pr-4"
              :class="column.align === 'right' ? 'text-right' : 'text-left'"
              :style="column.width ? { width: column.width } : undefined"
            >
              <span :class="column.srOnly ? 'sr-only' : ''">{{ column.label }}</span>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="keyOf(row)" class="transition hover:bg-surface-2/60">
            <td
              v-for="column in columns"
              :key="column.key"
              class="border-b border-hairline px-3 py-3.5 align-middle first:pl-4 last:pr-4"
              :class="[
                column.align === 'right' ? 'text-right' : 'text-left',
                column.mono ? 'tabular font-mono' : '',
                column.muted ? 'text-on-surface-variant' : '',
                column.truncate ? 'truncate' : '',
              ]"
              :style="column.maxWidth ? { maxWidth: column.maxWidth } : undefined"
            >
              <slot :name="`cell-${column.key}`" :row="row">{{ cellValue(row, column.key) }}</slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-if="$slots.footer" class="border-t border-hairline bg-surface-2">
      <slot name="footer" />
    </div>
  </div>
</template>
