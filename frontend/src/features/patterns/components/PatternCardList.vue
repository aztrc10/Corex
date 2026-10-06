<script setup lang="ts">
import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import RetentionBar from '@/shared/components/ui/RetentionBar.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { percent } from '@/shared/utils/format'
import { retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import type { PatternCatalogItem } from '@/features/patterns/types/patterns'
import { dueInfo } from '@/features/patterns/utils/due'

const props = defineProps<{ patterns: PatternCatalogItem[]; now: Date }>()

const due = (pattern: PatternCatalogItem) => dueInfo(pattern.state, props.now)
</script>

<template>
  <ul class="flex flex-col gap-3" aria-label="Catálogo de patrones">
    <li v-for="pattern in patterns" :key="pattern.id">
      <RouterLink
        :to="{ name: 'patterns.show', params: { pattern: pattern.slug } }"
        class="flex flex-col gap-2 rounded-lg border border-hairline bg-surface card-depth px-3 py-3 transition hover:border-hairline-hover active:bg-surface-2"
      >
        <span class="flex items-center gap-2">
          <TierChip :tier="pattern.tier" />
          <span class="min-w-0 truncate text-sm font-semibold">
            {{ pattern.pattern_name }}
          </span>
          <i
            class="bi bi-chevron-right ml-auto text-micro text-on-surface-variant"
            aria-hidden="true"
          />
        </span>

        <span v-if="pattern.state" class="flex flex-wrap items-center gap-2">
          <MemoryStateBadge :state="pattern.state.state" />
          <StrengthBadge :strength="pattern.state.strength" appearance="dot" />
        </span>
        <span v-else class="text-xs text-on-surface-variant">Sin practicar · Aún sin medir</span>

        <span v-if="pattern.state" class="flex items-center gap-3">
          <RetentionBar
            class="flex-1"
            :retention="pattern.state.retention"
            :tone="retentionTone(pattern.state.retention)"
          />
          <span
            class="tabular font-mono text-xs font-semibold"
            :class="TONE_TEXT[retentionTone(pattern.state.retention)]"
          >
            {{ percent(pattern.state.retention) }}
          </span>
        </span>

        <span class="flex items-center justify-between gap-3 text-xs text-on-surface-variant">
          <span
            ><span class="tabular font-mono">{{ pattern.problems_per_pattern }}</span>
            problemas</span
          >
          <span
            class="tabular font-mono"
            :class="
              due(pattern).overdue
                ? 'font-semibold text-danger'
                : pattern.state
                  ? 'font-medium text-on-surface'
                  : ''
            "
          >
            {{ due(pattern).relative }}
          </span>
        </span>
      </RouterLink>
    </li>
  </ul>
</template>
