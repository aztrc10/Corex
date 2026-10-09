<script setup lang="ts">
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import RoadmapLegendBar from '@/features/roadmap/components/RoadmapLegendBar.vue'
import RoadmapMeter from '@/features/roadmap/components/RoadmapMeter.vue'
import { COL_GAP, COL_W_MAX, COL_W_MIN, HEAD_H, ROW_GAP, ROW_H } from '@/features/roadmap/utils/board'
import { BOARD_FILTERS, LIST_FILTERS } from '@/features/roadmap/utils/filters'

// The shape of the map while it loads: the same filter strip, tier columns, pills, rows and legend
// the page draws, on the board's own geometry, so the answer lands in place instead of reflowing.
defineProps<{ board: boolean }>()

/** Patterns per tier of the whole catalogue, as the pattern seeder sizes its five tiers. */
const COLUMNS = [9, 17, 19, 19, 18]
const BOARD_HEIGHT = HEAD_H + Math.max(...COLUMNS) * (ROW_H + ROW_GAP)
/** Columns negotiate their width like the board's: between its bounds, scrolling (here, clipping) below. */
const BOARD_COLUMNS = `repeat(${COLUMNS.length}, minmax(${COL_W_MIN}px, ${COL_W_MAX}px))`
const NAME_WIDTHS = ['64%', '48%', '72%', '40%', '58%', '52%']
/** Enough rows to fill a phone screen below the tier tabs. */
const PHONE_ROWS = 8

/** A chip or tab is as wide as its label: the strip keeps its rhythm before the counts arrive. */
const labelWidth = (label: string) => `${(label.length * 0.4).toFixed(2)}rem`
</script>

<template>
  <div class="flex flex-col gap-4">
    <BaseSkeleton width="16rem" height="0.75rem" />

    <template v-if="board">
      <div class="flex flex-wrap gap-2">
        <span
          v-for="filter in BOARD_FILTERS"
          :key="filter.key"
          class="inline-flex h-8.5 items-center gap-2 rounded-full border border-hairline bg-surface px-3"
        >
          <BaseSkeleton :width="labelWidth(filter.label)" height="0.5rem" />
          <BaseSkeleton width="0.5rem" height="0.5rem" />
        </span>
      </div>

      <div class="overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
        <!-- The board's own scroller caps it at 36rem; the skeleton clips where the board scrolls. -->
        <div class="max-h-[36rem] overflow-hidden p-4">
          <div
            class="grid justify-center"
            :style="{
              gridTemplateColumns: BOARD_COLUMNS,
              columnGap: `${COL_GAP}px`,
              height: `${BOARD_HEIGHT}px`,
            }"
          >
            <div v-for="(rows, column) in COLUMNS" :key="column" class="min-w-0">
              <div class="flex flex-col gap-2" :style="{ height: `${HEAD_H}px` }">
                <div class="flex h-4 items-center justify-between">
                  <BaseSkeleton width="2.75rem" height="0.625rem" intensity="strong" />
                  <BaseSkeleton width="0.5rem" height="0.5rem" />
                </div>
                <div class="flex h-3.5 items-center">
                  <BaseSkeleton width="5.5rem" height="0.5rem" />
                </div>
                <RoadmapMeter :value="0" />
              </div>

              <div class="flex flex-col" :style="{ gap: `${ROW_GAP}px` }">
                <div
                  v-for="row in rows"
                  :key="row"
                  class="flex items-center gap-2 rounded-md border border-hairline bg-surface px-3"
                  :style="{ height: `${ROW_H}px` }"
                >
                  <span class="h-1.75 w-1.75 shrink-0 rounded-full bg-on-surface/10" />
                  <BaseSkeleton
                    :width="NAME_WIDTHS[(row + column * 2) % NAME_WIDTHS.length]"
                    height="0.5rem"
                  />
                  <BaseSkeleton width="1.75rem" height="0.5rem" class="ml-auto shrink-0" />
                </div>
              </div>
            </div>
          </div>
        </div>
        <RoadmapLegendBar />
      </div>
    </template>

    <template v-else>
      <div class="flex gap-5 overflow-hidden border-b border-hairline">
        <span
          v-for="filter in LIST_FILTERS"
          :key="filter.key"
          class="flex min-h-11 shrink-0 items-center px-0.5 pt-1 pb-2"
        >
          <BaseSkeleton :width="labelWidth(filter.label)" height="0.625rem" />
        </span>
      </div>

      <div class="overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
        <div class="flex gap-2 overflow-hidden border-b border-hairline px-5 py-3">
          <span
            v-for="column in COLUMNS.length"
            :key="column"
            class="flex min-h-12 min-w-21 shrink-0 flex-col justify-center gap-2 rounded-lg border border-hairline px-3 py-2"
          >
            <span class="flex h-4 items-center gap-2">
              <BaseSkeleton width="1rem" height="0.5rem" intensity="strong" />
              <BaseSkeleton width="0.5rem" height="0.5rem" />
            </span>
            <RoadmapMeter class="w-full" :value="0" />
          </span>
        </div>

        <div class="flex h-12 items-center gap-2 px-5 pt-2">
          <BaseSkeleton width="3.5rem" height="0.75rem" intensity="strong" />
          <BaseSkeleton width="5rem" height="0.5rem" />
        </div>

        <div
          v-for="row in PHONE_ROWS"
          :key="row"
          class="flex min-h-17 items-center gap-3 border-b border-hairline px-5 py-3 last:border-b-0"
        >
          <span class="h-2 w-2 shrink-0 rounded-full bg-on-surface/10" />
          <span class="flex min-w-0 flex-1 flex-col gap-2">
            <BaseSkeleton :width="NAME_WIDTHS[row % NAME_WIDTHS.length]" height="0.75rem" />
            <BaseSkeleton width="45%" height="0.5rem" />
          </span>
          <BaseSkeleton width="2.25rem" height="0.625rem" class="shrink-0" />
        </div>
      </div>
    </template>
  </div>
</template>
