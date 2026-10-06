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
  <div class="overflow-hidden rounded-lg border border-hairline bg-surface card-depth">
    <section v-for="group in groups" :key="group.key" :aria-labelledby="`agenda-${group.key}`">
      <header class="flex items-baseline gap-2 border-b border-hairline bg-surface-2 px-4 py-3">
        <h2
          :id="`agenda-${group.key}`"
          class="text-xs font-semibold"
          :class="TONE_TEXT[group.tone]"
        >
          {{ group.title }}
        </h2>
        <span class="tabular font-mono text-xs text-on-surface-variant">
          {{ group.reviews.length }} {{ plural(group.reviews.length, 'repaso', 'repasos') }}
        </span>
      </header>
      <ul>
        <li v-for="review in group.reviews" :key="review.pattern.id">
          <RouterLink
            :to="{ name: 'patterns.show', params: { pattern: review.pattern.slug } }"
            class="grid grid-cols-[1fr_auto] items-center gap-4 border-b border-hairline px-4 py-3 transition hover:bg-surface-2 md:grid-cols-[2.3fr_1.2fr_1.3fr_1.2fr]"
          >
            <span class="flex min-w-0 items-center gap-2">
              <TierChip :tier="review.pattern.tier" />
              <span class="truncate text-ui font-semibold">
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
