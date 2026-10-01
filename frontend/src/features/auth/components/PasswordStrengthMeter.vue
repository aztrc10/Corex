<script setup lang="ts">
import { computed } from 'vue'

import { passwordStrength } from '@/features/auth/utils/passwordStrength'

const props = defineProps<{ password: string }>()

const score = computed(() => passwordStrength(props.password))

const fills = ['', 'bg-danger', 'bg-warning', 'bg-telemetry-cyan', 'bg-success']
const labels = ['', 'débil', 'aceptable', 'buena', 'fuerte']
</script>

<template>
  <div class="grid grid-cols-4 gap-1" aria-hidden="true">
    <span
      v-for="segment in 4"
      :key="segment"
      class="h-[3px] rounded-full transition-colors duration-200 motion-reduce:transition-none"
      :class="segment <= score ? fills[score] : 'bg-hairline-hover'"
    />
  </div>
  <span class="sr-only" aria-live="polite">{{
    score ? `Seguridad de la contraseña: ${labels[score]}` : ''
  }}</span>
</template>
