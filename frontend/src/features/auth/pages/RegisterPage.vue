<script setup lang="ts">
import RegisterForm from '@/features/auth/components/RegisterForm.vue'
import AuthTelemetryPanel from '@/features/auth/components/AuthTelemetryPanel.vue'
</script>

<template>
  <div class="grid w-full grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-14">
    <!-- Form column -->
    <div class="flex w-full flex-col justify-center">
      <RegisterForm />
    </div>

    <!-- Telemetry column: hidden on mobile, shown from lg. -->
    <div class="hidden w-full justify-center lg:flex lg:justify-end">
      <AuthTelemetryPanel />
    </div>
  </div>
</template>
