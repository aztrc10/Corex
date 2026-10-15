<script setup lang="ts">
import LandingAction from '@/features/landing/components/LandingAction.vue';
import LandingHeadingLines from '@/features/landing/components/LandingHeadingLines.vue';
import InteractivePatternField from '@/features/landing/components/InteractivePatternField.vue';
import ProductPreview from '@/features/landing/components/ProductPreview.vue';
import { useLandingAccess } from '@/features/landing/composables/useLandingAccess';
import { accessNote, heroTitle } from '@/features/landing/data/content';
const { isAuthenticated } = useLandingAccess();
</script>

<template>
  <section id="inicio" class="landing-hero" aria-labelledby="landing-title" data-hero>
    <InteractivePatternField />
    <div class="landing-hero-glow" aria-hidden="true" data-hero-glow />
    <div class="landing-hero-content" data-hero-content>
      <p class="landing-eyebrow landing-hero-label" data-hero-fade>
        <span class="landing-dot landing-dot--pulse" />Tu compañero de práctica en algoritmos
      </p>
      <h1 id="landing-title"><LandingHeadingLines :text="heroTitle" :accent-from="2" /></h1>
      <p class="landing-hero-description" data-hero-fade>
        Para entrevistas técnicas, programación competitiva o para mejorar tu lógica. Tú resuelves
        donde siempre; Corex te dice qué patrón repasar y cuándo, antes de que se te olvide.
      </p>
      <div class="landing-hero-actions" data-hero-fade>
        <LandingAction data-magnetic />
        <a href="#como-funciona" class="landing-text-link"
          >Ver cómo funciona <i class="bi bi-arrow-down" aria-hidden="true"
        /></a>
      </div>
      <p v-if="!isAuthenticated" class="landing-access-note" data-hero-fade>{{ accessNote }}</p>
    </div>
    <div class="landing-hero-stage" data-hero-stage>
      <div class="landing-hero-card" data-hero-card>
        <div class="landing-tilt" data-tilt><ProductPreview view="panel" /></div>
      </div>
    </div>
  </section>
</template>
