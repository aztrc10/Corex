<script setup lang="ts">
import { computed } from 'vue'

import { STRENGTH_LABEL } from '@/shared/utils/memory'
import { TONE_TEXT, TONE_TINT } from '@/shared/utils/tone'
import {
  ROADMAP_STRENGTH_ICON,
  ROADMAP_STRENGTH_TONE,
  ROADMAP_TONE_BORDER,
} from '@/features/roadmap/utils/tone'
import type { MemoryStrength } from 'types/memory'

// `StrengthBadge` is not reused here on purpose: it hardcodes the app-wide `STRENGTH_TONE`, where
// `growing` is amber, and it draws no outline. On the map `growing` is blue and every chip is
// outlined, so this is a sibling of that badge rather than a variant of it.
const props = defineProps<{ strength: MemoryStrength | null }>()

const tone = computed(() =>
  props.strength === null ? null : ROADMAP_STRENGTH_TONE[props.strength],
)
</script>

<template>
  <span
    v-if="strength !== null && tone !== null"
    class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-[0.625rem] font-semibold whitespace-nowrap"
    :class="[TONE_TINT[tone], TONE_TEXT[tone], ROADMAP_TONE_BORDER[tone]]"
  >
    <i :class="['bi', ROADMAP_STRENGTH_ICON[strength], 'text-[0.5625rem]']" aria-hidden="true" />
    {{ STRENGTH_LABEL[strength] }}
  </span>
  <span
    v-else
    class="inline-flex items-center gap-1.5 rounded-md border border-hairline px-2 py-1 text-[0.625rem] font-semibold whitespace-nowrap text-on-surface-variant"
  >
    <i class="bi bi-circle text-[0.5625rem]" aria-hidden="true" />
    Sin practicar
  </span>
</template>
