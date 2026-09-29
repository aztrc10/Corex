<script setup lang="ts">
import LandingHeadingLines from '@/features/landing/components/LandingHeadingLines.vue';
import { fsrsConcepts, fsrsTarget, fsrsTitle } from '@/features/landing/data/content';
</script>

<template>
  <section id="fsrs" class="landing-fsrs" aria-labelledby="fsrs-title">
    <div class="landing-fsrs-heading">
      <p class="landing-eyebrow">FSRS, EN POCAS PALABRAS</p>
      <h2 id="fsrs-title" data-reveal>
        <LandingHeadingLines :text="fsrsTitle" :accent-from="1" />
      </h2>
      <p class="landing-body" data-fade-up>
        FSRS es un algoritmo abierto de repaso espaciado. Con cada resultado que registras, estima
        tres cosas de cada patrón.
      </p>
    </div>
    <div class="landing-fsrs-detail">
      <dl class="landing-fsrs-concepts">
        <div v-for="concept in fsrsConcepts" :key="concept.symbol" class="landing-fsrs-concept">
          <dt>
            <span class="landing-mono landing-accent-text" aria-hidden="true">{{
              concept.symbol
            }}</span
            >{{ concept.name }}
          </dt>
          <dd>{{ concept.text }}</dd>
        </div>
      </dl>
      <p class="landing-fsrs-rule" data-fade-up>
        <span class="landing-dot" />Cuando tu recuerdo estimado baja al {{ fsrsTarget }}, toca
        repasar.
      </p>
    </div>
  </section>
</template>
