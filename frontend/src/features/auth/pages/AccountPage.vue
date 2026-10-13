<script setup lang="ts">
import { useAuthStore } from '@/features/auth/stores/authStore'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import AccountProfileCard from '@/features/auth/components/AccountProfileCard.vue'
import ChangePasswordForm from '@/features/auth/components/ChangePasswordForm.vue'
import PracticeProfileCard from '@/features/practice/components/PracticeProfileCard.vue'

const store = useAuthStore()
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader title="Mi cuenta" :subtitle="store.user?.email ?? ''" />

    <div class="grid items-start gap-4 md:grid-cols-2">
      <AccountProfileCard v-if="store.user" :user="store.user" />

      <!-- Goal and rating change far more often than the password, so they come first. -->
      <PracticeProfileCard v-if="store.user?.role === 'user'" />

      <BaseCard>
        <h2 class="mb-4 text-base font-semibold text-on-surface">Cambiar contraseña</h2>
        <ChangePasswordForm />
      </BaseCard>
    </div>
  </section>
</template>
