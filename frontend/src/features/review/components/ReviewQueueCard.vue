<script setup lang="ts">
import { computed } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import StrengthBadge from '@/shared/components/ui/StrengthBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { percent } from '@/shared/utils/format'
import { retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'
import type { ReviewQueueItem } from '@/features/review/types/review'

const props = defineProps<{ item: ReviewQueueItem }>()

defineEmits<{ skip: [] }>()

const dueLabel = computed(() => {
  const due = parseApiDate(props.item.state.next_review_due)

  return due ? formatDayMonth(due) : '—'
})

const tone = computed(() => retentionTone(props.item.state.retention))
</script>

<template>
  <section class="rounded-[0.625rem] border border-hairline bg-surface px-4.5 py-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex min-w-0 flex-col gap-2">
        <div class="flex flex-wrap items-center gap-2.5">
          <TierChip :tier="item.pattern.tier" />
          <RouterLink
            :to="{ name: 'patterns.show', params: { pattern: item.pattern.slug } }"
            class="text-base font-bold tracking-tight transition hover:text-primary-accent"
          >
            {{ item.pattern.pattern_name }}
          </RouterLink>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <StrengthBadge :strength="item.state.strength" />
          <span
            v-if="item.is_overdue"
            class="rounded-sm bg-danger/12 px-1.5 py-0.5 text-[0.65625rem] font-semibold text-danger"
          >
            Vencido el {{ dueLabel }}
          </span>
          <span v-else class="text-[0.71875rem] text-on-surface-variant">
            Vence el {{ dueLabel }}
          </span>
        </div>
      </div>
      <div class="flex flex-col items-start gap-1.5 sm:items-end">
        <span class="text-xs font-medium text-on-surface-variant">Recuerdo hoy</span>
        <span
          class="tabular font-mono text-xl leading-none font-semibold tracking-tight"
          :class="TONE_TEXT[tone]"
        >
          {{ percent(item.state.retention) }}
        </span>
      </div>
    </div>

    <div class="mt-3.5 flex flex-col gap-2.5 border-t border-hairline pt-3.5">
      <p class="field-label">Problema sugerido</p>

      <template v-if="item.suggested_problem">
        <div class="flex flex-wrap items-center gap-2.5">
          <span class="text-[0.84375rem] font-semibold">
            {{ item.suggested_problem.problem_name }}
          </span>
          <DifficultyBadge
            v-if="item.suggested_problem.difficulty"
            :difficulty="item.suggested_problem.difficulty"
            shape="pill"
          />
          <span
            v-if="item.suggested_problem.last_attempted_at === null"
            class="text-[0.6875rem] text-on-surface-variant"
          >
            Nunca lo has intentado
          </span>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <a
            v-if="item.suggested_problem.url"
            :href="item.suggested_problem.url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex h-11 items-center gap-2 rounded-md border border-hairline bg-canvas px-3.5 text-[0.8125rem] font-medium text-primary-accent transition hover:border-hairline-hover active:bg-surface-2 sm:h-8.5"
            :aria-label="`Abrir ${item.suggested_problem.problem_name} en LeetCode`"
          >
            Abrir en LeetCode
            <i class="bi bi-box-arrow-up-right text-[0.6875rem]" aria-hidden="true" />
          </a>
          <BaseButton variant="ghost" size="sm" @click="$emit('skip')">Saltar</BaseButton>
        </div>
      </template>

      <template v-else>
        <p class="text-[0.78125rem] text-on-surface-variant">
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
