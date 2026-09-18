<script setup lang="ts">
import { computed } from 'vue'

import BaseDistributionBar from '@/shared/components/charts/BaseDistributionBar.vue'
import { RESULT_COLOR } from '@/shared/components/charts/palette'
import type { DistributionSegment } from '@/shared/components/charts/types'
import { RESULT_LABEL } from '@/shared/utils/memory'
import type { AttemptStats } from '@/features/patterns/types/patterns'
import type { ReportResult } from 'types/memory'

const props = defineProps<{ attempts: AttemptStats }>()

const ORDER: ReportResult[] = ['easy_solved', 'solved', 'hinted', 'failed']

const segments = computed<DistributionSegment[]>(() =>
  ORDER.map((key) => ({
    key,
    label: RESULT_LABEL[key],
    value: props.attempts.by_result[key],
    color: RESULT_COLOR[key],
  })),
)
</script>

<template>
  <section
    class="flex flex-col gap-3.5 rounded-[0.625rem] border border-hairline bg-surface px-4.5 py-4"
  >
    <header class="flex items-baseline justify-between gap-3">
      <h2 class="text-[0.84375rem] font-semibold">Distribución de resultados</h2>
      <span class="text-[0.71875rem] text-on-surface-variant">
        <span class="tabular font-mono text-on-surface">{{ attempts.total }}</span>
        {{ attempts.total === 1 ? 'intento' : 'intentos' }}
      </span>
    </header>
    <p class="text-[0.78125rem] leading-relaxed text-on-surface-variant">
      Cómo te fue en cada intento de este patrón, desde el primero.
    </p>
    <BaseDistributionBar
      :segments="segments"
      :label="`Distribución de los ${attempts.total} intentos por resultado`"
    />
  </section>
</template>
