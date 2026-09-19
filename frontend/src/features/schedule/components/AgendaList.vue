<script setup lang="ts">
import { computed } from 'vue'

import MemoryStateBadge from '@/shared/components/ui/MemoryStateBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { plural } from '@/shared/utils/format'
import { TONE_TEXT } from '@/shared/utils/tone'
import ReviewRetention from '@/features/schedule/components/ReviewRetention.vue'
import type { ScheduleReview } from '@/features/schedule/types/schedule'
import { agendaGroups, dueLabel } from '@/features/schedule/utils/calendar'

const props = defineProps<{ reviews: ScheduleReview[]; today: string }>()

const groups = computed(() => agendaGroups(props.reviews, props.today))
</script>

<template>
  <div class="overflow-hidden rounded-[0.625rem] border border-hairline bg-surface">
    <section v-for="group in groups" :key="group.key" :aria-labelledby="`agenda-${group.key}`">
      <header class="flex items-baseline gap-2 border-b border-hairline bg-surface-2 px-4.5 py-2.5">
        <h2
          :id="`agenda-${group.key}`"
          class="text-[0.71875rem] font-semibold"
          :class="TONE_TEXT[group.tone]"
        >
          {{ group.title }}
        </h2>
        <span class="tabular font-mono text-[0.6875rem] text-on-surface-variant">
          {{ group.reviews.length }} {{ plural(group.reviews.length, 'repaso', 'repasos') }}
        </span>
      </header>
      <ul>
        <li v-for="review in group.reviews" :key="review.pattern.id">
          <RouterLink
            :to="{ name: 'patterns.show', params: { pattern: review.pattern.slug } }"
            class="grid grid-cols-[1fr_auto] items-center gap-3.5 border-b border-hairline px-4.5 py-2.75 transition hover:bg-surface-2 md:grid-cols-[2.3fr_1.2fr_1.3fr_1.2fr]"
          >
            <span class="flex min-w-0 items-center gap-2.25">
              <TierChip :tier="review.pattern.tier" />
              <span class="truncate text-[0.8125rem] font-semibold">
                {{ review.pattern.pattern_name }}
              </span>
            </span>
            <MemoryStateBadge class="max-md:hidden" :state="review.state" />
            <ReviewRetention class="max-md:hidden" :retention="review.retention" />
            <span
              class="text-right text-xs"
              :class="review.is_overdue ? 'font-semibold text-danger' : 'text-on-surface-variant'"
            >
              {{ dueLabel(review, today) }}
            </span>
          </RouterLink>
        </li>
      </ul>
    </section>
  </div>
</template>
