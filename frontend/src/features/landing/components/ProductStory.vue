<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import LandingHeadingLines from '@/features/landing/components/LandingHeadingLines.vue';
import ProductPreview from '@/features/landing/components/ProductPreview.vue';
import { useLandingCarousel } from '@/features/landing/composables/useLandingCarousel';
import { landingStepsKey } from '@/features/landing/composables/useLandingMotion';
import { workflowSteps, workflowTitle } from '@/features/landing/data/content';

const track = ref<HTMLElement | null>(null);
const carousel = useLandingCarousel(track);
const pinned = inject(landingStepsKey, null);

// Which step is on screen: the carousel on phones, the pinned sequence on desktop. When every
// step is visible at once (reduced motion), none is marked current.
const active = computed(() =>
  carousel.scrollable.value ? carousel.active.value : (pinned?.active.value ?? null),
);

function seek(index: number) {
  if (carousel.scrollable.value) return carousel.go(index);
  if (pinned?.seek(index)) return;
  track.value
    ?.querySelectorAll<HTMLElement>('[data-step]')
    [index]?.scrollIntoView({ block: 'center' });
}
</script>

<!-- One list for every layout: a snapping carousel on phones, a pinned two-column sequence with
     the cards stacked in one cell on desktop, plain rows when motion is reduced. -->
<template>
  <section id="como-funciona" class="landing-workflow" aria-labelledby="workflow-title">
    <div class="landing-workflow-intro">
      <div class="landing-section-heading">
        <span class="landing-eyebrow">02 / CÓMO FUNCIONA</span
        ><span class="landing-mono">DE UN INTENTO AL SIGUIENTE</span>
      </div>
      <div class="landing-workflow-heading">
        <h2 id="workflow-title" data-reveal>
          <LandingHeadingLines :text="workflowTitle" :accent-from="1" />
        </h2>
        <p class="landing-body" data-fade-up>
          Un patrón es una estrategia que se repite en muchos problemas, como Two Pointers o Binary
          Search.
        </p>
      </div>
    </div>
    <div class="landing-workflow-stage" data-workflow>
      <div
        ref="track"
        class="landing-steps"
        :role="carousel.scrollable.value ? 'region' : undefined"
        :aria-label="carousel.scrollable.value ? 'Pasos del flujo' : undefined"
        :tabindex="carousel.scrollable.value ? 0 : undefined"
      >
        <span class="landing-steps-progress" aria-hidden="true"><span data-steps-fill /></span>
        <span class="landing-steps-backdrop" aria-hidden="true" />
        <div
          v-for="(step, index) in workflowSteps"
          :key="step.number"
          class="landing-step"
          :class="{ 'landing-step--active': active === index }"
          data-step
        >
          <div class="landing-step-copy">
            <span class="landing-chapter-index landing-mono"
              >{{ step.number }} <span>/ 03</span></span
            >
            <h3>
              <button
                type="button"
                class="landing-step-button"
                :aria-current="active === index ? 'step' : undefined"
                @click="seek(index)"
              >
                {{ step.title }}
              </button>
            </h3>
            <p class="landing-body">{{ step.description }}</p>
          </div>
          <div class="landing-step-card" data-step-card>
            <ProductPreview :view="step.view" />
          </div>
        </div>
      </div>
      <div v-show="carousel.scrollable.value" class="landing-dots">
        <button
          v-for="(step, index) in workflowSteps"
          :key="step.number"
          type="button"
          class="landing-dot-button"
          :aria-label="`Ir al paso ${index + 1}`"
          :aria-current="active === index ? 'step' : undefined"
          @click="seek(index)"
        >
          <span />
        </button>
      </div>
    </div>
  </section>
</template>
