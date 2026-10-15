<script setup lang="ts">
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue';
import LandingAction from '@/features/landing/components/LandingAction.vue';
import { useLandingAccess } from '@/features/landing/composables/useLandingAccess';
const { isAuthenticated } = useLandingAccess();
</script>

<template>
  <header class="landing-nav" data-landing-nav>
    <a href="#inicio" class="landing-brand" aria-label="Corex, volver al inicio">
      <img src="/media/logo.png" alt="" width="28" height="28" />
      <span class="landing-wordmark">corex<span class="landing-brand-dot">.</span></span>
    </a>
    <nav class="landing-nav-links" aria-label="Secciones de la landing">
      <a href="#para-quien">Para quién</a>
      <a href="#como-funciona">Cómo funciona</a>
      <a href="#el-metodo">El método</a>
      <a href="#preguntas">Preguntas</a>
    </nav>
    <div class="landing-nav-actions">
      <ThemeToggle class="landing-desktop-only" />
      <RouterLink v-if="!isAuthenticated" :to="{ name: 'login' }" class="landing-login"
        ><span class="landing-desktop-only">Iniciar sesión</span
        ><span class="landing-mobile-only">Entrar</span></RouterLink
      >
      <LandingAction />
    </div>
  </header>
</template>
