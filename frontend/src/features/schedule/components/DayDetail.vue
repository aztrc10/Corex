<script setup lang="ts">
import { computed } from 'vue'

import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { formatWeekdayDayMonth } from '@/shared/utils/date'
import { capitalize, plural } from '@/shared/utils/format'
import ReviewRetention from '@/features/schedule/components/ReviewRetention.vue'
import type { ScheduleReview } from '@/features/schedule/types/schedule'
import { reviewTime, toDate } from '@/features/schedule/utils/calendar'

const props = defineProps<{ date: string; reviews: ScheduleReview[] }>()

const title = computed(() => capitalize(formatWeekdayDayMonth(toDate(props.date), 'UTC')))
</script>

<template>
  <section
    class="flex flex-col gap-3 rounded-lg border border-hairline bg-surface card-depth p-4"
    aria-live="polite"
  >
    <header>
      <h2 class="text-sm font-semibold">{{ title }}</h2>
      <p class="mt-1 text-xs text-on-surface-variant">
        <template v-if="reviews.length > 0">
          {{ reviews.length }}
          {{ plural(reviews.length, 'repaso programado', 'repasos programados') }}
        </template>
        <template v-else>Nada programado para este día.</template>
      </p>
    </header>

    <ul v-if="reviews.length > 0" class="flex flex-col">
      <li
        v-for="review in reviews"
        :key="review.pattern.id"
        class="flex flex-col gap-2 border-t border-hairline py-3"
      >
        <span class="flex min-w-0 items-center gap-2">
          <TierChip :tier="review.pattern.tier" />
          <RouterLink
            :to="{ name: 'patterns.show', params: { pattern: review.pattern.slug } }"
            class="-my-3 truncate py-3 text-xs/5 font-semibold text-primary-accent hover:underline sm:my-0 sm:py-0"
          >
            {{ review.pattern.pattern_name }}
          </RouterLink>
        </span>
        <span class="flex flex-wrap items-center gap-2">
          <MemoryStateBadge :state="review.state" />
          <span class="tabular font-mono text-xs text-on-surface-variant">
            {{ reviewTime(review) }}
          </span>
          <span
            v-if="review.is_overdue"
            class="rounded-sm bg-danger/12 px-2 py-0.5 text-xs font-semibold text-danger"
          >
            Vencido
          </span>
        </span>
        <ReviewRetention :retention="review.retention" />
      </li>
    </ul>
  </section>
</template>
