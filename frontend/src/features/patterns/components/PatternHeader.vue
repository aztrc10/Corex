<script setup lang="ts">
import type { RouteLocationRaw } from 'vue-router'

import TierChip from '@/shared/components/ui/TierChip.vue'

defineProps<{
  name: string
  tier: number
  backLabel: string
  backTo: RouteLocationRaw
}>()
</script>

<template>
  <header class="flex flex-col gap-4">
    <RouterLink
      :to="backTo"
      class="-my-2 inline-flex min-h-11 items-center gap-2 self-start text-xs text-on-surface-variant transition hover:text-on-surface sm:my-0 sm:min-h-0"
    >
      <i class="bi bi-chevron-left text-micro" aria-hidden="true" />
      {{ backLabel }}
    </RouterLink>

    <div class="flex flex-wrap items-end justify-between gap-5">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3">
          <h1 tabindex="-1" class="text-xl font-bold tracking-tight outline-none">{{ name }}</h1>
          <TierChip :tier="tier" long />
        </div>
        <div
          v-if="$slots.default"
          class="mt-3 flex flex-wrap items-center gap-2 text-ui text-on-surface-variant"
        >
          <slot />
        </div>
      </div>
      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-3 max-sm:w-full">
        <slot name="actions" />
      </div>
    </div>
  </header>
</template>
