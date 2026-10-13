<script setup lang="ts">
import { computed } from 'vue'

import { revealStart } from '@/shared/utils/reveal'

const props = withDefaults(
  defineProps<{
    currentPage: number
    lastPage: number
    from?: number | null
    to?: number | null
    total?: number | null
    itemLabel?: string
    /**
     * The list being paged. A new page brings its start into view and focus, instead of leaving
     * the user at the pager below results they never saw.
     */
    reveal?: HTMLElement | null
  }>(),
  { from: null, to: null, total: null, itemLabel: 'resultados', reveal: null },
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
  revealStart(props.reveal, { focus: true })
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3">
    <p v-if="hasRange" class="text-xs text-on-surface-variant">
      Mostrando <span class="tabular font-mono">{{ from }}–{{ to }}</span> de
      <span class="tabular font-mono">{{ total }}</span> {{ itemLabel }}
    </p>
    <span v-else />

    <!-- Phones get a counter between the arrows instead of five numbered buttons: seven 44px
         targets do not fit a 360px screen, and an overflow widens the whole page. -->
    <nav
      v-if="lastPage > 1"
      aria-label="Paginación"
      class="flex w-full items-center justify-between gap-2 sm:w-auto sm:justify-start"
    >
      <button
        type="button"
        aria-label="Página anterior"
        :disabled="currentPage <= 1"
        class="focus-ring inline-flex h-11 w-11 items-center justify-center rounded-md border border-hairline text-on-surface-variant transition-[border-color,opacity] duration-150 hover:border-hairline-hover disabled:cursor-not-allowed disabled:opacity-50 sm:h-7 sm:w-7"
        @click="go(currentPage - 1)"
      >
        <i class="bi bi-chevron-left text-micro" aria-hidden="true" />
      </button>

      <p class="tabular font-mono text-xs text-on-surface-variant sm:hidden" aria-live="polite">
        Página <span class="font-semibold text-on-surface">{{ currentPage }}</span> de
        {{ lastPage }}
      </p>

      <button
        v-for="page in pages"
        :key="page"
        type="button"
        :aria-label="`Página ${page}`"
        :aria-current="page === currentPage ? 'page' : undefined"
        class="focus-ring tabular hidden h-7 min-w-7 items-center justify-center rounded-md px-2 font-mono text-xs transition-[border-color] duration-150 sm:inline-flex"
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
        class="focus-ring inline-flex h-11 w-11 items-center justify-center rounded-md border border-hairline text-on-surface-variant transition-[border-color,opacity] duration-150 hover:border-hairline-hover disabled:cursor-not-allowed disabled:opacity-50 sm:h-7 sm:w-7"
        @click="go(currentPage + 1)"
      >
        <i class="bi bi-chevron-right text-micro" aria-hidden="true" />
      </button>
    </nav>
  </div>
</template>
