<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import ConfirmDialog from '@/shared/components/feedback/ConfirmDialog.vue'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BasePagination from '@/shared/components/data/BasePagination.vue'
import type { BreadcrumbItem } from '@/shared/components/navigation/AppPageHeader.vue'
import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'
import BaseSearchField from '@/shared/components/data/BaseSearchField.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import ProblemFormModal from '@/features/admin/components/ProblemFormModal.vue'
import ProblemsTable from '@/features/admin/components/ProblemsTable.vue'
import type { Problem, ProblemPayload } from '@/features/admin/types/admin'
import { useAdminProblemsStore } from '@/features/admin/stores/adminProblemsStore'
import { useToast } from '@/shared/composables/useToast'

const props = defineProps<{ pattern: string }>()

const store = useAdminProblemsStore()
const toast = useToast()

const formOpen = ref(false)
const editing = ref<Problem | null>(null)
const removing = ref<Problem | null>(null)

onMounted(() => store.loadForPattern(props.pattern))
watch(
  () => props.pattern,
  (value) => store.loadForPattern(value),
)

const breadcrumb = computed<BreadcrumbItem[]>(() => [
  { label: 'Patrones', to: { name: 'admin.patterns' } },
  { label: props.pattern, mono: true },
  { label: 'Problemas' },
])

const showSkeleton = computed(
  () => store.items.length === 0 && (store.status === 'loading' || store.status === 'idle'),
)
const refreshing = computed(() => store.status === 'loading' && store.items.length > 0)

const actionError = computed(() => (store.status === 'error' ? '' : store.error))

const errorIcon = computed(() => {
  if (store.errorStatus === 404) return 'bi-slash-circle'
  if (store.errorStatus === 403) return 'bi-exclamation-triangle'

  return 'bi-exclamation-octagon'
})

const problemCount = computed(() => store.meta?.total ?? store.items.length)

function openCreate() {
  editing.value = null
  formOpen.value = true
}

function openEdit(problem: Problem) {
  editing.value = problem
  formOpen.value = true
}

async function submitForm(payload: ProblemPayload) {
  const result = await store.save(payload, editing.value?.slug)
  if (result !== false) {
    formOpen.value = false
    toast.success(result)
  }
}

async function confirmRemove() {
  const target = removing.value
  if (!target) return

  const result = await store.remove(target.slug)
  if (result !== false) {
    removing.value = null
    toast.success(result)
  }
}
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader :title="`Problemas de ${store.patternName}`" :breadcrumbs="breadcrumb">
      <template #subtitle>
        <BaseBadge v-if="store.patternDetail" mono>T{{ store.patternDetail.tier }}</BaseBadge>
        <span v-if="store.status === 'ok'">
          {{ problemCount }}
          {{ problemCount === 1 ? 'problema vinculado' : 'problemas vinculados' }} a este patrón.
        </span>
      </template>
      <template #actions>
        <BaseButton
          v-if="!store.notFound"
          icon="bi-plus-lg"
          icon-position="leading"
          @click="openCreate"
        >
          Nuevo problema
        </BaseButton>
      </template>
    </AppPageHeader>

    <BaseFilterBar v-if="store.status !== 'error'">
      <div class="min-w-0 flex-1 basis-70">
        <BaseSearchField
          id="problem-search"
          :model-value="store.filters.problem_name"
          label="Buscar por título"
          placeholder="p. ej. two"
          @update:model-value="store.setFilters({ problem_name: $event })"
        />
      </div>
      <template #meta>
        Orden: <span class="font-mono text-primary-accent">title ASC</span> · 20 por página
      </template>
    </BaseFilterBar>

    <AlertMessage
      v-if="actionError"
      :message="actionError"
      icon="bi-exclamation-octagon"
      dismissible
      :auto-dismiss-ms="8000"
      @dismiss="store.clearError()"
    />

    <BaseTableSkeleton v-if="showSkeleton" :rows="5" message="Cargando problemas del patrón…" />

    <div v-else-if="store.status === 'error'" class="state-in flex flex-col gap-3">
      <AlertMessage :title="store.errorTitle" :message="store.error" :icon="errorIcon" />
      <div
        class="flex flex-col items-center gap-3 rounded-lg border border-hairline bg-surface px-6 py-8 text-center"
      >
        <p class="text-ui text-on-surface-variant">La tabla no se ha podido mostrar.</p>
        <div class="flex flex-wrap justify-center gap-3">
          <BaseButton
            variant="ghost"
            size="sm"
            icon="bi-arrow-left"
            icon-position="leading"
            @click="$router.push({ name: 'admin.patterns' })"
          >
            Volver a patrones
          </BaseButton>
          <BaseButton
            v-if="!store.notFound"
            variant="ghost"
            size="sm"
            icon="bi-arrow-clockwise"
            icon-position="leading"
            @click="store.loadForPattern(props.pattern)"
          >
            Reintentar
          </BaseButton>
        </div>
      </div>
    </div>

    <BaseEmptyState
      v-else-if="store.isEmpty && store.hasFilters"
      icon="bi-search"
      title="Sin resultados"
      description="Ningún problema de este patrón coincide con la búsqueda."
    >
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-x-lg"
        icon-position="leading"
        @click="store.setFilters({ problem_name: '' })"
      >
        Limpiar búsqueda
      </BaseButton>
    </BaseEmptyState>

    <BaseEmptyState
      v-else-if="store.isEmpty"
      icon="bi-code-square"
      title="Este patrón no tiene problemas"
      :description="`Vincula el primer problema para que los usuarios puedan practicar «${store.patternName}».`"
    >
      <BaseButton icon="bi-plus-lg" icon-position="leading" @click="openCreate">
        Crear el primer problema
      </BaseButton>
    </BaseEmptyState>

    <div
      v-else
      class="state-in"
      :aria-busy="refreshing"
      :class="refreshing ? 'opacity-60 transition-opacity' : ''"
    >
      <ProblemsTable :problems="store.items" @edit="openEdit" @remove="removing = $event">
        <template #footer>
          <BasePagination
            v-if="store.meta"
            :current-page="store.meta.current_page"
            :last-page="store.meta.last_page"
            :from="store.meta.from"
            :to="store.meta.to"
            :total="store.meta.total"
            item-label="problemas"
            @update:page="store.setFilters({ page: $event })"
          />
        </template>
      </ProblemsTable>
    </div>

    <ProblemFormModal
      :open="formOpen"
      :model="editing"
      :pattern-slug="store.patternDetail?.slug ?? props.pattern"
      :saving="store.saving"
      :field-errors="store.fieldErrors"
      :general-error="store.error"
      @submit="submitForm"
      @close="formOpen = false"
    />

    <ConfirmDialog
      :open="removing !== null"
      :title="`Eliminar «${removing?.problem_name}»`"
      confirm-label="Eliminar problema"
      :loading="store.saving"
      @confirm="confirmRemove"
      @close="removing = null"
    >
      Se eliminarán también sus vínculos con los patrones. Si algún usuario ya lo reportó, no se
      eliminará: sus reports son su historial. Esta acción no se puede deshacer.
    </ConfirmDialog>
  </section>
</template>
