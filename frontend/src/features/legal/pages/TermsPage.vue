<script setup lang="ts">
import LegalDocument from '@/features/legal/components/LegalDocument.vue';
import { termsOfUse } from '@/features/legal/data/content';
</script>

<template>
  <LegalDocument :document="termsOfUse" />
</template>
