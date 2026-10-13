<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue';
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue';
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import { plural } from '@/shared/utils/format';
import { revealStart } from '@/shared/utils/reveal';
import ReportFeedbackCard from '@/features/reports/components/ReportFeedbackCard.vue';
import ReportForm from '@/features/reports/components/ReportForm.vue';
import { useReportFormStore } from '@/features/reports/stores/reportFormStore';
import { useReportsStore } from '@/features/reports/stores/reportsStore';
import ReviewQueueCard from '@/features/review/components/ReviewQueueCard.vue';
import ReviewQueueDone from '@/features/review/components/ReviewQueueDone.vue';
import ReviewQueueProgress from '@/features/review/components/ReviewQueueProgress.vue';
import { useReviewStore } from '@/features/review/stores/reviewStore';

const router = useRouter();
const review = useReviewStore();
const form = useReportFormStore();
const reports = useReportsStore();

onMounted(() => {
  form.reset();
  reports.loadPatternOptions();
  review.load();
});

const subtitle = computed(() => {
  if (review.status !== 'ok' || review.total === 0) return '';

  return `${review.total} ${plural(review.total, 'patrón te toca', 'patrones te tocan')} hoy.`;
});

const reviewed = computed(() => review.completed.length);
const skipped = computed(() => review.total - reviewed.value);

// The feedback card belongs to the step that produced it; clear it before moving on. The step
// counts as reviewed only if the attempt went under its pattern: the form lets go of the step's
// pattern for a problem that does not have it.
function goToNext() {
  const patternId = form.feedback?.pattern.id;
  form.reset();
  if (patternId !== undefined) {
    review.complete(patternId);
  } else {
    review.advance();
  }
}

function skip() {
  form.reset();
  review.skip();
}
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Repasar hoy" :subtitle="subtitle">
      <template #actions>
        <BaseButton
          variant="ghost"
          size="sm"
          icon="bi-x-lg"
          icon-position="leading"
          :to="{ name: 'dashboard' }"
        >
          Salir
        </BaseButton>
      </template>
    </AppPageHeader>

    <div
      v-if="review.status === 'loading' || review.status === 'idle'"
      role="status"
      aria-live="polite"
      class="loading-in flex flex-col gap-4"
    >
      <BaseSkeleton height="3rem" rounded="md" />
      <BaseSkeleton height="9rem" rounded="md" />
      <BaseSkeleton height="16rem" rounded="md" />
      <span class="sr-only">Cargando tu cola de repaso…</span>
    </div>

    <BaseEmptyState
      v-else-if="review.status === 'error'"
      icon="bi-exclamation-triangle"
      tone="danger"
      title="No pudimos cargar tu cola de repaso"
      :description="review.error"
    >
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-arrow-clockwise"
        icon-position="leading"
        @click="review.load()"
      >
        Reintentar
      </BaseButton>
    </BaseEmptyState>

    <BaseEmptyState
      v-else-if="review.isEmpty"
      icon="bi-check-circle"
      title="Estás al día"
      description="No tienes repasos pendientes. Consulta el próximo en tu calendario."
    >
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-calendar3"
        icon-position="leading"
        :to="{ name: 'schedule' }"
      >
        Ver calendario
      </BaseButton>
    </BaseEmptyState>

    <ReviewQueueDone
      v-else-if="review.isFinished"
      class="state-in" :reviewed="reviewed" :skipped="skipped" />

    <div v-else-if="review.current" class="state-in flex flex-col gap-4">
      <!-- A single-pattern review has no "how far along" to show. -->
      <ReviewQueueProgress v-if="review.total > 1" :done="review.index" :total="review.total" />

      <Transition
        name="page"
        mode="out-in"
        @after-enter="(entered) => revealStart(entered as HTMLElement, { focus: true })"
      >
        <ReportFeedbackCard
          v-if="form.feedback"
          key="feedback"
          :feedback="form.feedback"
          :continue-with="review.remaining > 1 ? 'next' : 'finish'"
          @next="goToNext"
          @history="router.push({ name: 'reports' })"
        />

        <div
          v-else
          :key="review.current.pattern.id"
          tabindex="-1"
          class="flex scroll-mt-header flex-col gap-4 outline-none"
        >
          <ReviewQueueCard :item="review.current" />
          <ReportForm
            :key="review.current.pattern.id"
            mode="review"
            :suggested-problem="review.current.suggested_problem"
            :locked-pattern="review.current.pattern"
            @skip="skip"
          />
        </div>
      </Transition>
    </div>
  </section>
</template>
