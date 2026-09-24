<script setup lang="ts">
import { STRENGTH_LABEL } from '@/shared/utils/memory'
import RoadmapDot from '@/features/roadmap/components/RoadmapDot.vue'
import type { MemoryStrength } from 'types/memory'

// Ordered best to worst, then the unpracticed outline: the legend reads as a journey, which is the
// same order the colors mean on the board.
const STRENGTHS: MemoryStrength[] = ['solid', 'growing', 'fragile', 'building']
</script>

<template>
  <div
    class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-hairline px-4 py-3 text-xs text-on-surface-variant"
  >
    <span v-for="strength in STRENGTHS" :key="strength" class="flex items-center gap-2">
      <RoadmapDot :strength="strength" size="lg" />
      {{ STRENGTH_LABEL[strength] }}
    </span>
    <span class="flex items-center gap-2">
      <RoadmapDot :strength="null" size="lg" />
      Sin practicar
    </span>
    <span class="ml-auto hidden lg:inline">Selecciona un patrón para ver sus dependencias</span>
  </div>
</template>
