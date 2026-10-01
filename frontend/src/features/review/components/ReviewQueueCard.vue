<script setup lang="ts">
import { computed } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import { openProblemLabel, PLATFORM_LABEL, retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import type { ReviewQueueItem } from '@/features/review/types/review'

const props = defineProps<{ item: ReviewQueueItem }>()

defineEmits<{ skip: [] }>()

const dueLabel = computed(() => {
  const due = parseApiDate(props.item.state.next_review_due)

  return due ? formatDayMonth(due) : '—'
})

const tone = computed(() => retentionTone(props.item.state.retention))

const platform = computed(() => props.item.suggested_problem?.platform ?? null)

/** Names the judge when there is one; a link to any other site just opens the problem. */
const openText = computed(() =>
  platform.value && platform.value !== 'other'
    ? `Abrir en ${PLATFORM_LABEL[platform.value]}`
    : 'Abrir problema',
)
</script>

<template>
  <section class="rounded-lg border border-hairline bg-surface px-4 py-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex min-w-0 flex-col gap-2">
        <div class="flex flex-wrap items-center gap-3">
          <TierChip :tier="item.pattern.tier" />
          <RouterLink
            :to="{ name: 'patterns.show', params: { pattern: item.pattern.slug } }"
            class="text-base font-bold tracking-tight transition hover:text-primary-accent max-sm:touch-target"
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
          <span v-else class="text-xs text-on-surface-variant"> Vence el {{ dueLabel }} </span>
        </div>
      </div>
      <div class="flex flex-col items-start gap-2 sm:items-end">
        <span class="text-xs font-medium text-on-surface-variant">Recuerdo hoy</span>
        <span
          class="tabular font-mono text-xl leading-none font-semibold tracking-tight"
          :class="TONE_TEXT[tone]"
        >
          {{ percent(item.state.retention) }}
        </span>
      </div>
    </div>

    <div class="mt-4 flex flex-col gap-3 border-t border-hairline pt-4">
      <p class="field-label">Problema sugerido</p>

      <template v-if="item.suggested_problem">
        <div class="flex flex-wrap items-center gap-3">
          <span class="text-sm font-semibold">
            {{ item.suggested_problem.problem_name }}
          </span>
          <DifficultyBadge
            v-if="item.suggested_problem.difficulty"
            :difficulty="item.suggested_problem.difficulty"
            shape="pill"
          />
          <span
            v-if="item.suggested_problem.last_attempted_at === null"
            class="text-xs text-on-surface-variant"
          >
            Nunca lo has intentado
          </span>
        </div>
        <div class="flex flex-wrap items-center gap-3">
          <a
            v-if="item.suggested_problem.url"
            :href="item.suggested_problem.url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex h-11 items-center gap-2 rounded-md border border-hairline bg-canvas px-4 text-ui font-medium text-primary-accent transition hover:border-hairline-hover active:bg-surface-2 sm:h-9"
            :aria-label="openProblemLabel(item.suggested_problem.problem_name, platform)"
          >
            {{ openText }}
            <i class="bi bi-box-arrow-up-right text-xs" aria-hidden="true" />
          </a>
          <BaseButton variant="ghost" size="sm" @click="$emit('skip')">Saltar</BaseButton>
        </div>
      </template>

      <template v-else>
        <p class="text-xs text-on-surface-variant">
          Este patrón todavía no tiene problemas asociados. Puedes registrar el intento eligiendo
          cualquier problema del catálogo.
        </p>
        <BaseButton class="self-start" variant="ghost" size="sm" @click="$emit('skip')">
          Saltar
        </BaseButton>
      </template>
    </div>
  </section>
</template>
