<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import ConfirmDialog from '@/shared/components/feedback/ConfirmDialog.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseSelect from '@/shared/components/ui/BaseSelect.vue'
import type { SelectOption } from '@/shared/components/ui/types'
import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'
import BasePagination from '@/shared/components/data/BasePagination.vue'
import BaseSearchField from '@/shared/components/data/BaseSearchField.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import ProblemFormModal from '@/features/admin/components/ProblemFormModal.vue'
import ProblemsTable from '@/features/admin/components/ProblemsTable.vue'
import { DIFFICULTY_OPTIONS } from '@/features/admin/types/admin'
import type { Difficulty, Problem, ProblemPayload } from '@/features/admin/types/admin'
import { useAdminPatternsStore } from '@/features/admin/stores/adminPatternsStore'
import { useAdminProblemsStore } from '@/features/admin/stores/adminProblemsStore'
import { useToast } from '@/shared/composables/useToast'

const store = useAdminProblemsStore()
const patternsStore = useAdminPatternsStore()
const toast = useToast()

const formOpen = ref(false)
const editing = ref<Problem | null>(null)
const removing = ref<Problem | null>(null)

onMounted(() => {
  store.loadCatalog()
  patternsStore.loadOptions()
})

const patternOptions = computed<SelectOption[]>(() =>
  patternsStore.options.map((pattern) => ({
    value: pattern.slug,
    label: `T${pattern.tier} · ${pattern.pattern_name}`,
  })),
)

const showSkeleton = computed(
  () => store.items.length === 0 && (store.status === 'loading' || store.status === 'idle'),
)
const refreshing = computed(() => store.status === 'loading' && store.items.length > 0)

// A failed save or delete leaves the list intact: surface it as a banner.
const actionError = computed(() => (store.status === 'error' ? '' : store.error))

const errorIcon = computed(() =>
  store.errorStatus === 403 ? 'bi-exclamation-triangle' : 'bi-exclamation-octagon',
)

const activeFilter = computed(() => {
  const parts: string[] = []
  if (store.filters.problem_name) parts.push(`problem_name=${store.filters.problem_name}`)
  if (store.filters.difficulty) parts.push(`difficulty=${store.filters.difficulty}`)
  if (store.filters.pattern) parts.push(`pattern=${store.filters.pattern}`)

  return parts.join(' · ')
})

function openCreate() {
  editing.value = null
  formOpen.value = true
}

function openEdit(problem: Problem) {
  editing.value = problem
  formOpen.value = true
}

function setDifficulty(value: string | number) {
  store.setFilters({ difficulty: (value === '' ? '' : value) as Difficulty | '' })
}

function setPattern(value: string | number) {
  store.setFilters({ pattern: value === '' ? '' : String(value) })
}

function clearFilters() {
  store.setFilters({ problem_name: '', difficulty: '', pattern: '' })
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
    <AppPageHeader
      title="Problemas"
      subtitle="Catálogo completo de problemas y los patrones a los que están vinculados."
    >
      <template #actions>
        <BaseButton icon="bi-plus-lg" icon-position="leading" @click="openCreate">
          Nuevo problema
        </BaseButton>
      </template>
    </AppPageHeader>

    <BaseFilterBar v-if="store.status !== 'error'">
      <div class="min-w-0 flex-1 basis-60">
        <BaseSearchField
          id="catalog-search"
          :model-value="store.filters.problem_name"
          label="Buscar por título"
          placeholder="p. ej. two"
          @update:model-value="store.setFilters({ problem_name: $event })"
        />
      </div>
      <div class="w-full sm:w-36">
        <BaseSelect
          id="catalog-difficulty"
          label="Dificultad"
          placeholder="Todas"
          :options="DIFFICULTY_OPTIONS"
          :model-value="store.filters.difficulty"
          @update:model-value="setDifficulty"
        />
      </div>
      <div class="w-full sm:w-56">
        <BaseSelect
          id="catalog-pattern"
          label="Patrón"
          placeholder="Todos"
          :options="patternOptions"
          :model-value="store.filters.pattern"
          @update:model-value="setPattern"
        />
      </div>
      <template v-if="activeFilter" #meta>
        Filtro activo:
        <span class="font-mono text-primary-accent">{{ activeFilter }}</span>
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

    <BaseTableSkeleton v-if="showSkeleton" :rows="6" message="Cargando el catálogo…" />

    <div v-else-if="store.status === 'error'" class="state-in flex flex-col gap-3">
      <AlertMessage :title="store.errorTitle" :message="store.error" :icon="errorIcon" />
      <div
        class="flex flex-col items-center gap-3 rounded-lg border border-hairline bg-surface card-depth px-6 py-8 text-center"
      >
        <p class="text-ui text-on-surface-variant">La tabla no se ha podido mostrar.</p>
        <BaseButton
          variant="ghost"
          size="sm"
          icon="bi-arrow-clockwise"
          icon-position="leading"
          @click="store.loadCatalog()"
        >
          Reintentar
        </BaseButton>
      </div>
    </div>

    <BaseEmptyState
      v-else-if="store.isEmpty && store.hasFilters"
      icon="bi-search"
      title="Sin resultados"
      description="Ningún problema coincide con los filtros aplicados."
    >
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-x-lg"
        icon-position="leading"
        @click="clearFilters"
      >
        Limpiar filtros
      </BaseButton>
    </BaseEmptyState>

    <BaseEmptyState
      v-else-if="store.isEmpty"
      icon="bi-code-square"
      title="Todavía no hay problemas"
      description="Crea el primer problema y vincúlalo a los patrones que le correspondan."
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
      <ProblemsTable
        show-patterns
        :problems="store.items"
        @edit="openEdit"
        @remove="removing = $event"
      >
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
      :pattern-options="patternsStore.options"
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
