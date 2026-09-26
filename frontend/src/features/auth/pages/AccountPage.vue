<script setup lang="ts">
import { useAuthStore } from '@/features/auth/stores/authStore'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import ChangePasswordForm from '@/features/auth/components/ChangePasswordForm.vue'

const store = useAuthStore()
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Mi cuenta" :subtitle="store.user?.email ?? ''" />

    <BaseCard class="max-w-xl">
      <h2 class="mb-4 text-base font-semibold text-on-surface">Cambiar contraseña</h2>
      <ChangePasswordForm />
    </BaseCard>
  </section>
</template>
