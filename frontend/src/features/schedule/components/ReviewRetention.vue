<script setup lang="ts">
import { computed } from 'vue'

import RetentionBar from '@/shared/components/ui/RetentionBar.vue'
import { percent } from '@/shared/utils/format'
import { retentionTone } from '@/shared/utils/memory'
import { TONE_TEXT } from '@/shared/utils/tone'

const props = defineProps<{ retention: number | null }>()

const tone = computed(() => retentionTone(props.retention))
</script>

<template>
  <span class="flex items-center gap-2">
    <RetentionBar class="flex-1" :retention="retention" :tone="tone" />
    <span
      class="tabular min-w-9 text-right font-mono text-[0.71875rem] font-semibold"
      :class="TONE_TEXT[tone]"
    >
      {{ percent(retention) }}
    </span>
  </span>
</template>
