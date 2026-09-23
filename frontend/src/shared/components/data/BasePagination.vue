<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    currentPage: number
    lastPage: number
    from?: number | null
    to?: number | null
    total?: number | null
    itemLabel?: string
  }>(),
  { from: null, to: null, total: null, itemLabel: 'resultados' },
)

const emit = defineEmits<{ 'update:page': [page: number] }>()

// Sliding window of at most five page numbers, centred on the current page.
const pages = computed<number[]>(() => {
  const size = Math.min(5, Math.max(props.lastPage, 1))
  const centred = props.currentPage - Math.floor(size / 2)
  const start = Math.min(Math.max(1, centred), Math.max(1, props.lastPage - size + 1))

  return Array.from({ length: size }, (_, index) => start + index)
})

const hasRange = computed(() => props.from !== null && props.to !== null && props.total !== null)

function go(page: number) {
  if (page < 1 || page > props.lastPage || page === props.currentPage) return

  emit('update:page', page)
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-3">
    <p v-if="hasRange" class="text-[0.6875rem] text-on-surface-variant">
      Mostrando <span class="tabular font-mono">{{ from }}–{{ to }}</span> de
      <span class="tabular font-mono">{{ total }}</span> {{ itemLabel }}
    </p>
    <span v-else />

    <nav v-if="lastPage > 1" aria-label="Paginación" class="flex items-center gap-1.5">
      <button
        type="button"
        aria-label="Página anterior"
        :disabled="currentPage <= 1"
        class="focus-ring inline-flex h-10 w-10 items-center justify-center rounded-md border border-hairline text-on-surface-variant transition hover:border-hairline-hover disabled:cursor-not-allowed disabled:opacity-50 sm:h-7 sm:w-7"
        @click="go(currentPage - 1)"
      >
        <i class="bi bi-chevron-left text-[0.625rem]" aria-hidden="true" />
      </button>

      <button
        v-for="page in pages"
        :key="page"
        type="button"
        :aria-label="`Página ${page}`"
        :aria-current="page === currentPage ? 'page' : undefined"
        class="focus-ring tabular inline-flex h-10 min-w-10 items-center justify-center rounded-md px-1.5 font-mono text-[0.6875rem] transition sm:h-7 sm:min-w-7"
        :class="
          page === currentPage
            ? 'border border-transparent bg-primary font-semibold text-on-primary'
            : 'border border-hairline text-on-surface-variant hover:border-hairline-hover'
        "
        @click="go(page)"
      >
        {{ page }}
      </button>

      <button
        type="button"
        aria-label="Página siguiente"
        :disabled="currentPage >= lastPage"
        class="focus-ring inline-flex h-10 w-10 items-center justify-center rounded-md border border-hairline text-on-surface-variant transition hover:border-hairline-hover disabled:cursor-not-allowed disabled:opacity-50 sm:h-7 sm:w-7"
        @click="go(currentPage + 1)"
      >
        <i class="bi bi-chevron-right text-[0.625rem]" aria-hidden="true" />
      </button>
    </nav>
  </div>
</template>
