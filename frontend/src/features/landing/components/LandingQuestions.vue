<script setup lang="ts">
import { onBeforeUnmount } from 'vue';
import LandingHeadingLines from '@/features/landing/components/LandingHeadingLines.vue';
import { questions, questionsTitle } from '@/features/landing/data/content';
import { ScrollTrigger } from '@/features/landing/utils/motion';

// The answer grows over 0.5s; triggers below the list are measured again once it settles.
let refresh: ReturnType<typeof setTimeout> | undefined;
function remeasure() {
  clearTimeout(refresh);
  refresh = setTimeout(() => ScrollTrigger.refresh(), 560);
}
onBeforeUnmount(() => clearTimeout(refresh));
</script>

<template>
  <section id="preguntas" class="landing-questions" aria-labelledby="questions-title">
    <div class="landing-questions-heading">
      <p class="landing-eyebrow">04 / PREGUNTAS</p>
      <h2 id="questions-title" data-reveal><LandingHeadingLines :text="questionsTitle" /></h2>
    </div>
    <div class="landing-question-list">
      <details
        v-for="(item, index) in questions"
        :key="item.question"
        :id="item.id"
        name="landing-questions"
        :open="index === 0"
        data-row
        @toggle="remeasure"
      >
        <summary data-row-item>
          {{ item.question }}<i class="bi bi-plus-lg" aria-hidden="true" />
        </summary>
        <p data-row-item>{{ item.answer }}</p>
      </details>
    </div>
  </section>
</template>
