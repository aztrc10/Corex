<script setup lang="ts">
import { computed } from 'vue'

import type { UserRole } from '@/features/auth/services/authService'
import { useAuthStore } from '@/features/auth/stores/authStore'
import AdminDashboardView from '@/features/Dashboard/components/AdminDashboardView.vue'
import UserDashboardView from '@/features/Dashboard/components/UserDashboardView.vue'

const authStore = useAuthStore()

const dashboardComponent = computed(() => {
  const role = authStore.user?.role as UserRole | undefined

  if (role === 'admin') {
    return AdminDashboardView
  }

  if (role === 'user') {
    return UserDashboardView
  }

  return null
})
</script>

<template>
  <component :is="dashboardComponent" v-if="dashboardComponent" />
  
  <div v-else class="flex justify-center items-center py-12">
    <p class="text-on-surface-variant">Cargando panel...</p>
  </div>
</template>
