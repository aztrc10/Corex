<script setup lang="ts">
import { onMounted } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import BaseStatCard from '@/shared/components/data/BaseStatCard.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import LogoutButton from '@/features/auth/components/LogoutButton.vue'
import { useDashboardStore } from '@/features/Dashboard/stores/dashboardStore'

const store = useDashboardStore()

onMounted(() => store.fetchAdminOverview())
</script>

<template>
  <section class="flex flex-col gap-5">
    <AppPageHeader title="Resumen del administrador">
      <template #actions>
        <LogoutButton />
      </template>
    </AppPageHeader>

    <div
      v-if="store.loadingOverview || (!store.adminOverview && !store.error)"
      role="status"
      aria-live="polite"
      class="grid gap-4 sm:grid-cols-3"
    >
      <BaseCard v-for="slot in 3" :key="slot">
        <div class="flex flex-col gap-3.5">
          <BaseSkeleton width="6rem" intensity="strong" />
          <BaseSkeleton width="5.5rem" height="2.5rem" rounded="md" />
        </div>
      </BaseCard>
      <span class="sr-only">Cargando el resumen del administrador…</span>
    </div>

    <div v-else-if="store.error" class="flex flex-col items-start gap-3">
      <AlertMessage :message="store.error" icon="bi-exclamation-octagon" />
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-arrow-clockwise"
        icon-position="leading"
        @click="store.fetchAdminOverview()"
      >
        Reintentar
      </BaseButton>
    </div>

    <div v-else-if="store.adminOverview" class="grid gap-4 sm:grid-cols-3">
      <BaseStatCard
        label="Usuarios activos"
        icon="bi-people"
        :value="store.adminOverview.active_users"
      />
      <BaseStatCard
        label="Patrones"
        icon="bi-diagram-3"
        :value="store.adminOverview.actual_patterns"
      />
      <BaseStatCard
        label="Problemas"
        icon="bi-code-square"
        :value="store.adminOverview.actual_problems"
      />
    </div>
  </section>
</template>
