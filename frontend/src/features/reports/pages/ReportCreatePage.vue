<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import ReportFeedbackCard from '@/features/reports/components/ReportFeedbackCard.vue';
import ReportForm from '@/features/reports/components/ReportForm.vue';
import { useReportFormStore } from '@/features/reports/stores/reportFormStore';
import { useReportsStore } from '@/features/reports/stores/reportsStore';

const route = useRoute();
const router = useRouter();
const form = useReportFormStore();
const reports = useReportsStore();

/** Reads a string query parameter; anything else counts as absent. */
function queryString(name: string): string {
  const value = route.query[name];

  return typeof value === 'string' ? value : '';
}

/** `?pattern=<slug>`, set by the roadmap's "Practicar". */
const patternSlug = computed(() => queryString('pattern'));

/** `?problem=<slug>`, set by the problem catalog's "Registrar intento". */
const problemSlug = computed(() => queryString('problem'));

/** `?url=<judge link>`, set by the catalog's link lookup for a problem outside the catalog. */
const presetUrl = computed(() => queryString('url'));

/** `?from=dashboard`, set by the dashboard's "Por comprobar": backing out returns there. */
const fromDashboard = computed(() => queryString('from') === 'dashboard');

const breadcrumbs = computed(() =>
  fromDashboard.value
    ? [{ label: 'Resumen', to: { name: 'dashboard' } }, { label: 'Registrar intento' }]
    : [],
);

/**
 * The pattern the roadmap sent us to practise. It resolves once the options land, and settles
 * step 02 so the form never asks for a pattern the user already chose on the map.
 */
const lockedPattern = computed(
  () => reports.patternOptions.find((option) => option.slug === patternSlug.value) ?? null,
);

onMounted(() => {
  form.reset();
  // Landing here without a pattern clears the filter, so a stale narrowing never hides the
  // catalogue from someone who came straight to "Registrar intento".
  form.searchProblems({ pattern: patternSlug.value });
  form.loadPresetProblem(problemSlug.value);
  reports.loadPatternOptions();
});

function goToHistory() {
  router.push({ name: 'reports' });
}

function leave() {
  router.push(fromDashboard.value ? { name: 'dashboard' } : { name: 'reports' });
}
</script>

<template>
  <Transition name="page" mode="out-in">
    <ReportFeedbackCard
      v-if="form.feedback"
      key="feedback"
      :feedback="form.feedback"
      @again="form.reset()"
      @history="goToHistory"
    />
    <section v-else key="form" class="flex flex-col gap-4">
      <AppPageHeader
        title="Registrar intento"
        subtitle="Elige el patrón y tu resultado. Corex ajusta tu próximo repaso."
        :breadcrumbs="breadcrumbs"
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
      <ReportForm
        :locked-pattern="lockedPattern"
        :suggested-problem="form.presetProblem"
        :preset-url="presetUrl"
        @cancel="leave"
      />
    </section>
  </Transition>
</template>
