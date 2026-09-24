<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import ReportFeedbackCard from '@/features/reports/components/ReportFeedbackCard.vue'
import ReportForm from '@/features/reports/components/ReportForm.vue'
import { useReportFormStore } from '@/features/reports/stores/reportFormStore'
import { useReportsStore } from '@/features/reports/stores/reportsStore'

const route = useRoute()
const router = useRouter()
const form = useReportFormStore()
const reports = useReportsStore()

/** `?pattern=<slug>`, set by the roadmap's "Practicar". */
const patternSlug = computed(() =>
  typeof route.query.pattern === 'string' ? route.query.pattern : '',
)

/**
 * The pattern the roadmap sent us to practise. It resolves once the options land, and settles
 * step 02 so the form never asks for a pattern the user already chose on the map.
 */
const lockedPattern = computed(
  () => reports.patternOptions.find((option) => option.slug === patternSlug.value) ?? null,
)

onMounted(() => {
  form.reset()
  // Landing here without a pattern clears the filter, so a stale narrowing never hides the
  // catalogue from someone who came straight to "Registrar intento".
  form.searchProblems({ pattern: patternSlug.value })
  reports.loadPatternOptions()
})

function goToHistory() {
  router.push({ name: 'reports' })
}
</script>

<template>
  <ReportFeedbackCard
    v-if="form.feedback"
    :feedback="form.feedback"
    @again="form.reset()"
    @history="goToHistory"
  />
  <section v-else class="flex flex-col gap-4">
    <AppPageHeader
      title="Registrar intento"
      subtitle="Cuenta cómo te fue y Corex recalcula la memoria del patrón."
    >
      <template #actions>
        <BaseButton
          variant="ghost"
          size="sm"
          icon="bi-clock-history"
          icon-position="leading"
          @click="goToHistory"
        >
          Historial
        </BaseButton>
      </template>
    </AppPageHeader>
    <ReportForm :locked-pattern="lockedPattern" @cancel="goToHistory" />
  </section>
</template>
