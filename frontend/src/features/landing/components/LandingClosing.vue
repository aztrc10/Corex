<script setup lang="ts">
import LandingAction from '@/features/landing/components/LandingAction.vue';
import OrbitalScene from '@/features/landing/components/OrbitalScene.vue';
import { useLandingAccess } from '@/features/landing/composables/useLandingAccess';
import { accessNote, closingWords } from '@/features/landing/data/content';
const { isAuthenticated } = useLandingAccess();
</script>

<template>
  <section
    id="empezar"
    class="landing-closing"
    aria-labelledby="closing-title"
    tabindex="-1"
    data-closing
  >
    <div class="landing-closing-orbit" aria-hidden="true" data-orbit><OrbitalScene /></div>
    <div class="landing-closing-content">
      <h2 id="closing-title" data-closing-title>
        <template v-for="(word, index) in closingWords" :key="index"
          ><span :class="{ 'landing-accent-text': word.accent }" data-word>{{ word.text }}</span
          >{{ index < closingWords.length - 1 ? ' ' : '' }}</template
        >
      </h2>
      <div class="landing-closing-actions">
        <LandingAction data-magnetic /><RouterLink
          v-if="!isAuthenticated"
          :to="{ name: 'login' }"
          class="landing-text-link"
          >Ya tengo cuenta <i class="bi bi-arrow-right" aria-hidden="true"
        /></RouterLink>
      </div>
      <p v-if="!isAuthenticated" class="landing-access-note">{{ accessNote }}</p>
    </div>
  </section>
  <footer class="landing-footer">
    <a href="#inicio" class="landing-wordmark landing-footer-brand"
      >corex<span class="landing-brand-dot">.</span></a
    ><span>Resuelve. Registra. Repasa.</span>
    <nav class="landing-footer-links" aria-label="Legal">
      <RouterLink :to="{ name: 'privacy' }">Privacidad</RouterLink>
      <RouterLink :to="{ name: 'terms' }">Términos</RouterLink>
    </nav>
    <span class="landing-mono">© {{ new Date().getFullYear() }} COREX</span>
  </footer>
</template>
