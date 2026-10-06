<script setup lang="ts">
import { tierLabel } from '@/shared/utils/tier'

/**
 * `long` is the chip beside a title or a status chip ("Tier 2 · Estructuras"), on the same
 * metrics as those chips. The short `T2` is for dense rows: the code is what the eye scans, and
 * the tooltip and the screen reader get its meaning.
 */
withDefaults(defineProps<{ tier: number; long?: boolean }>(), { long: false })
</script>

<template>
  <span
    v-if="long"
    class="inline-flex flex-none items-center rounded-md border border-hairline bg-on-surface/5 px-2 py-1 text-micro font-semibold whitespace-nowrap text-on-surface-variant"
  >
    {{ tierLabel(tier) }}
  </span>
  <span
    v-else
    :title="tierLabel(tier)"
    class="tabular inline-flex flex-none items-center justify-center rounded-sm border border-hairline bg-on-surface/5 px-2 py-0.5 font-mono text-xs font-semibold text-on-surface"
  >
    <span aria-hidden="true">T{{ tier }}</span>
    <span class="sr-only">{{ tierLabel(tier) }}</span>
  </span>
</template>
