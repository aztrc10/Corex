<script setup lang="ts">
import { computed } from 'vue'

import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import { retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import type { ReviewQueueItem } from '@/features/review/types/review'

// The step's header: which pattern is due and why. The problem to solve and every action live in
// the form below, so nothing here competes with them.
const props = defineProps<{ item: ReviewQueueItem }>()

const dueLabel = computed(() => {
  const due = parseApiDate(props.item.state.next_review_due)

  return due ? formatDayMonth(due) : '—'
})

const tone = computed(() => retentionTone(props.item.state.retention))

/**
 * While FSRS is still learning or relearning a pattern, its reviews come close together on fixed
 * steps, so recall can read 100% and the review still be due. Say that instead of a number that
 * seems to argue against reviewing.
 */
const STEP_REASON: Partial<Record<ReviewQueueItem['state']['state'], string>> = {
  learning: 'Primeros repasos: van seguidos hasta que el patrón se asiente.',
  relearning: 'Tras un fallo: repasos seguidos hasta recuperarlo.',
}

const stepReason = computed(() => STEP_REASON[props.item.state.state] ?? null)
</script>

<template>
  <section
    class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-hairline bg-surface card-spotlight px-4 py-4"
  >
    <div class="flex min-w-0 flex-col gap-2">
      <div class="flex flex-wrap items-center gap-3">
        <TierChip :tier="item.pattern.tier" />
        <RouterLink
          :to="{ name: 'patterns.show', params: { pattern: item.pattern.slug } }"
          class="text-base font-bold tracking-tight transition-colors hover:text-primary-accent max-sm:touch-target"
        >
          {{ item.pattern.pattern_name }}
        </RouterLink>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <StrengthBadge :strength="item.state.strength" />
        <span
          v-if="item.is_overdue"
          class="rounded-sm bg-danger/12 px-2 py-0.5 text-xs font-semibold text-danger"
        >
          Vencido el {{ dueLabel }}
        </span>
        <span v-else class="text-xs text-on-surface-variant">Vence el {{ dueLabel }}</span>
      </div>
    </div>

    <p v-if="stepReason" class="max-w-[17rem] text-xs text-on-surface-variant sm:text-right">
      {{ stepReason }}
    </p>
    <div v-else class="flex flex-col items-start gap-2 sm:items-end">
      <span class="text-xs font-medium text-on-surface-variant">Recuerdo hoy</span>
      <span
        class="tabular font-mono text-xl leading-none font-semibold tracking-tight"
        :class="TONE_TEXT[tone]"
      >
        {{ percent(item.state.retention) }}
      </span>
    </div>
  </section>
</template>
