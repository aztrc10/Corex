<script setup lang="ts">
import { TONE_FILL, TONE_TEXT, TONE_TINT, type Tone } from '@/shared/utils/tone'
import type { ScheduleReview } from '@/features/schedule/types/schedule'

defineProps<{ review: ScheduleReview; tone: Tone }>()
</script>

<template>
  <!-- A tinted pill on wider screens; just a colored dot on phones. -->
  <span
    class="flex min-w-0 items-center gap-1 rounded-sm px-1.25 py-0.5 text-[0.625rem] leading-snug max-sm:hidden"
    :class="[TONE_TINT[tone], TONE_TEXT[tone]]"
  >
    <span class="tabular flex-none font-mono text-[0.53125rem] font-bold opacity-80">
      T{{ review.pattern.tier }}
    </span>
    <span class="truncate">{{ review.pattern.pattern_name }}</span>
  </span>
  <span
    class="block h-1.25 w-1.25 rounded-full sm:hidden"
    :class="TONE_FILL[tone]"
    :aria-label="review.pattern.pattern_name"
  />
</template>
