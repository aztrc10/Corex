<script setup lang="ts">
import { useLandingAccess } from '@/features/landing/composables/useLandingAccess';
const { action } = useLandingAccess();
</script>

<template>
  <RouterLink :to="action.to" class="landing-action">
    {{ action.label }} <i class="bi bi-arrow-up-right" aria-hidden="true" />
  </RouterLink>
</template>
