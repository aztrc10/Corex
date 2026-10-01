<script setup lang="ts">
import LegalDocument from '@/features/legal/components/LegalDocument.vue';
import { privacyPolicy } from '@/features/legal/data/content';
</script>

<template>
  <LegalDocument :document="privacyPolicy" />
</template>
