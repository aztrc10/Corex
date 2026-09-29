<script setup lang="ts">
import { provide, ref } from 'vue';
import LandingNavigation from '@/features/landing/components/LandingNavigation.vue';
import LandingHero from '@/features/landing/components/LandingHero.vue';
import MemoryStory from '@/features/landing/components/MemoryStory.vue';
import FsrsPrimer from '@/features/landing/components/FsrsPrimer.vue';
import ProductStory from '@/features/landing/components/ProductStory.vue';
import LandingQuestions from '@/features/landing/components/LandingQuestions.vue';
import LandingClosing from '@/features/landing/components/LandingClosing.vue';
import { useLandingPointer } from '@/features/landing/composables/useLandingPointer';
import {
  landingStepsKey,
  useLandingMotion,
} from '@/features/landing/composables/useLandingMotion';
import { useLandingScroll } from '@/features/landing/composables/useLandingScroll';
import { useLandingMetadata } from '@/features/landing/composables/useLandingMetadata';

const root = ref<HTMLElement | null>(null);
const motion = useLandingMotion(root);
provide(landingStepsKey, motion.steps);
const { navigateSection } = useLandingScroll(root, motion.ready);
useLandingPointer(root);
useLandingMetadata();
</script>

<template>
  <div ref="root" class="landing" @click="navigateSection">
    <a href="#empezar" class="landing-skip">Saltar la experiencia</a>
    <LandingNavigation />
    <main id="main-content">
      <LandingHero /><MemoryStory /><FsrsPrimer /><ProductStory /><LandingQuestions /><LandingClosing />
    </main>
  </div>
</template>
