<script setup lang="ts">
import { computed } from 'vue'

import { TONE_FILL, type Tone } from '@/shared/utils/tone'

const props = withDefaults(
  defineProps<{
    retention: number | null
    tone: Tone
    /** `false` drops the mount entrance, for callers that drive the fill themselves. */
    animate?: boolean
  }>(),
  { animate: true },
)

const width = computed(() => `${Math.round((props.retention ?? 0) * 100)}%`)
</script>

<template>
  <span class="block h-1 overflow-hidden rounded-xs bg-on-surface/10" aria-hidden="true">
    <span
      class="block h-full"
      :class="[TONE_FILL[tone], { 'meter-fill': animate }]"
      :style="{ width }"
    />
  </span>
</template>
