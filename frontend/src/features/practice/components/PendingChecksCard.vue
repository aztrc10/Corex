<script setup lang="ts">
import { computed, onMounted } from 'vue'

import BaseCard from '@/shared/components/ui/BaseCard.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { plural } from '@/shared/utils/format'
import { useRoadmapStore } from '@/features/roadmap/stores/roadmapStore'

/**
 * The patterns the user declared they know and has not proved yet, three at a time: a memory only
 * starts with a report, so checking a few a day keeps the review load from arriving all at once.
 */
const SHOWN = 3

const roadmap = useRoadmapStore()

// Reloaded on every visit: a pattern reported since the last load is checked and must leave the list.
// The nodes on screen stay while it loads, so the card does not flicker.
onMounted(() => roadmap.load())

const next = computed(() => roadmap.pendingChecks.slice(0, SHOWN))
const rest = computed(() => Math.max(0, roadmap.pendingChecks.length - SHOWN))
</script>

<template>
  <BaseCard v-if="next.length > 0" :padded="false">
    <div class="flex flex-col gap-1 px-4 pt-4 pb-3">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-sm font-semibold">Por comprobar</h2>
        <span class="tabular text-xs text-on-surface-variant">
          {{ roadmap.pendingChecks.length }}
          {{ plural(roadmap.pendingChecks.length, 'patrón', 'patrones') }} que ya dominas
        </span>
      </div>
      <p class="max-w-[65ch] text-xs text-pretty text-on-surface-variant">
        Resuelve un problema de cada uno y repórtalo: desde ahí Corex agenda su repaso. Con unos
        pocos al día basta.
      </p>
    </div>

    <RouterLink
      v-for="node in next"
      :key="node.id"
      :to="{ name: 'reports.create', query: { pattern: node.slug, from: 'dashboard' } }"
      class="flex min-h-11 items-center gap-3 border-t border-hairline px-4 py-3 transition-colors duration-150 ease-out hover:bg-surface-2 active:bg-surface-2 sm:min-h-0"
    >
      <TierChip :tier="node.tier" />
      <span class="min-w-0 flex-1 truncate text-ui font-bold">{{ node.name }}</span>
      <span class="flex shrink-0 items-center gap-1 text-xs font-semibold text-primary-accent">
        Practicar
        <i class="bi bi-arrow-right" aria-hidden="true" />
      </span>
    </RouterLink>

    <RouterLink
      v-if="rest > 0"
      :to="{ name: 'roadmap' }"
      class="flex min-h-11 items-center border-t border-hairline px-4 py-3 text-xs text-on-surface-variant transition-colors duration-150 ease-out hover:text-on-surface sm:min-h-0"
    >
      Ver {{ plural(rest, 'el otro', `los otros ${rest}`) }} en el roadmap
    </RouterLink>
  </BaseCard>
</template>
