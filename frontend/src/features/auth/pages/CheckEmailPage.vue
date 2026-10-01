<script setup lang="ts">
import CheckEmailPanel from '@/features/auth/components/CheckEmailPanel.vue'

defineProps<{ kind: 'reset' | 'verify' }>()
</script>

<template>
  <CheckEmailPanel :kind="kind" />
</template>
