<script setup lang="ts">
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'

import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import ReportFeedbackCard from '@/features/reports/components/ReportFeedbackCard.vue'
import ReportForm from '@/features/reports/components/ReportForm.vue'
import { useReportFormStore } from '@/features/reports/stores/reportFormStore'
import { useReportsStore } from '@/features/reports/stores/reportsStore'

const router = useRouter()
const form = useReportFormStore()
const reports = useReportsStore()

onMounted(() => {
  form.reset()
  form.searchProblems()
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
    <ReportForm @cancel="goToHistory" />
  </section>
</template>
