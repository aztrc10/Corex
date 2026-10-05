<script setup lang="ts">
import { watch } from 'vue'
import { useRouter } from 'vue-router'

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import ReportDetailCard from '@/features/reports/components/ReportDetailCard.vue'
import { useReportsStore } from '@/features/reports/stores/reportsStore'

const props = defineProps<{ report: string }>()

const router = useRouter()
const store = useReportsStore()

// Immediate: the previous report never flashes before the new one starts loading.
watch(
  () => props.report,
  (report) => store.loadDetail(report),
  { immediate: true },
)
</script>

<template>
  <div
    v-if="store.detailStatus === 'loading' || store.detailStatus === 'idle'"
    role="status"
    aria-live="polite"
    class="loading-in mx-auto flex w-full max-w-[41.25rem] flex-col gap-3"
  >
    <BaseSkeleton height="7rem" rounded="md" />
    <BaseSkeleton height="12rem" rounded="md" />
    <span class="sr-only">Cargando el intento…</span>
  </div>

  <BaseEmptyState
    v-else-if="store.notFound"
    icon="bi-file-earmark-x"
    tone="danger"
    title="Este intento no existe"
    description="Puede que el enlace esté mal. Tu historial sigue intacto."
  >
    <BaseButton
      icon="bi-arrow-left"
      icon-position="leading"
      @click="router.push({ name: 'reports' })"
    >
      Volver al historial
    </BaseButton>
  </BaseEmptyState>

  <BaseEmptyState
    v-else-if="!store.detail"
    icon="bi-exclamation-triangle"
    tone="danger"
    title="No pudimos cargar este intento"
    :description="store.detailError"
  >
    <BaseButton
      variant="ghost"
      size="sm"
      icon="bi-arrow-clockwise"
      icon-position="leading"
      @click="store.loadDetail(report)"
    >
      Reintentar
    </BaseButton>
  </BaseEmptyState>

  <ReportDetailCard v-else class="state-in" :report="store.detail" />
</template>
