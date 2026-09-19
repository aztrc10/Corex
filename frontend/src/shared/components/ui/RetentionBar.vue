<script setup lang="ts">
import { computed } from 'vue'

import { TONE_FILL, type Tone } from '@/shared/utils/tone'

const props = defineProps<{ retention: number | null; tone: Tone }>()

const width = computed(() => `${Math.round((props.retention ?? 0) * 100)}%`)
</script>

<template>
  <span class="block h-1 overflow-hidden rounded-xs bg-on-surface/10" aria-hidden="true">
    <span class="meter-fill block h-full" :class="TONE_FILL[tone]" :style="{ width }" />
  </span>
</template>
