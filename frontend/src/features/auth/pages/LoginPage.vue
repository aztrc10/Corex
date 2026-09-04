<script setup lang="ts">
import LoginForm from '@/features/auth/components/LoginForm.vue'
import SessionResumePanel from '@/features/auth/components/SessionResumePanel.vue'
</script>

<template>
  <div class="grid w-full grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-14">
    <div class="flex w-full flex-col justify-center">
      <LoginForm />
    </div>

    <div class="hidden w-full justify-center lg:flex lg:justify-end">
      <SessionResumePanel />
    </div>
  </div>
</template>
