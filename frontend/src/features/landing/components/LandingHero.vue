<script setup lang="ts">
import LandingAction from '@/features/landing/components/LandingAction.vue';
import LandingHeadingLines from '@/features/landing/components/LandingHeadingLines.vue';
import InteractivePatternField from '@/features/landing/components/InteractivePatternField.vue';
import ProductPreview from '@/features/landing/components/ProductPreview.vue';
import { heroTitle } from '@/features/landing/data/content';
</script>

<template>
  <section id="inicio" class="landing-hero" aria-labelledby="landing-title" data-hero>
    <InteractivePatternField />
    <div class="landing-hero-glow" aria-hidden="true" data-hero-glow />
    <div class="landing-hero-content" data-hero-content>
      <p class="landing-eyebrow" data-hero-fade>
        <span class="landing-dot landing-dot--pulse" />LA PRÁCTICA EVOLUCIONA
      </p>
      <h1 id="landing-title"><LandingHeadingLines :text="heroTitle" :accent-from="2" /></h1>
      <p class="landing-hero-description" data-hero-fade>
        Practica algoritmos, registra tu resultado y repasa cada patrón cuando tu memoria lo
        necesita.
      </p>
      <div class="landing-hero-actions" data-hero-fade>
        <LandingAction data-magnetic />
        <a href="#el-metodo" class="landing-text-link"
          >Descubre cómo <i class="bi bi-arrow-down" aria-hidden="true"
        /></a>
      </div>
    </div>
    <div class="landing-hero-stage" data-hero-stage>
      <div class="landing-hero-card" data-hero-card>
        <div class="landing-tilt" data-tilt><ProductPreview view="panel" /></div>
      </div>
    </div>
    <div class="landing-hero-bottom" data-hero-bottom>
      <span class="landing-mono">MENOS OLVIDAR. MÁS CONECTAR.</span>
      <a href="#el-metodo" class="landing-scroll-cue landing-mono"
        >EXPLORA EL MÉTODO <i class="bi bi-arrow-down" aria-hidden="true"
      /></a>
      <span class="landing-mono">01 — 05</span>
    </div>
  </section>
</template>
