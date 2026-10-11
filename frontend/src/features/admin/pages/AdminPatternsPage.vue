<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import ConfirmDialog from '@/shared/components/feedback/ConfirmDialog.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BasePagination from '@/shared/components/data/BasePagination.vue'
import BaseSelect from '@/shared/components/ui/BaseSelect.vue'
import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'
import BaseSearchField from '@/shared/components/data/BaseSearchField.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import PatternFormModal from '@/features/admin/components/PatternFormModal.vue'
import PatternsTable from '@/features/admin/components/PatternsTable.vue'
import { TIER_OPTIONS } from '@/features/admin/types/admin'
import type { Pattern, PatternPayload, Tier } from '@/features/admin/types/admin'
import { useAdminPatternsStore } from '@/features/admin/stores/adminPatternsStore'
import { useToast } from '@/shared/composables/useToast'

const store = useAdminPatternsStore()
const toast = useToast()

const formOpen = ref(false)
const editing = ref<Pattern | null>(null)
const removing = ref<Pattern | null>(null)

onMounted(() => store.load())

const showSkeleton = computed(
  () => store.items.length === 0 && (store.status === 'loading' || store.status === 'idle'),
)
const refreshing = computed(() => store.status === 'loading' && store.items.length > 0)

// A failed save or delete leaves the list intact: surface it as a banner, not a dead end.
const actionError = computed(() => (store.status === 'error' ? '' : store.error))

const errorIcon = computed(() =>
  store.errorStatus === 403 ? 'bi-exclamation-triangle' : 'bi-exclamation-octagon',
)

const activeFilter = computed(() => {
  const parts: string[] = []
  if (store.filters.pattern_name) parts.push(`pattern_name=${store.filters.pattern_name}`)
  if (store.filters.tier) parts.push(`tier=${store.filters.tier}`)

  return parts.join(' · ')
})

function openCreate() {
  editing.value = null
  formOpen.value = true
}

function openEdit(pattern: Pattern) {
  editing.value = pattern
  formOpen.value = true
}

function setTier(value: string | number) {
  const tier = value === '' ? '' : (Number(value) as Tier)
  store.setFilters({ tier })
}

function clearFilters() {
  store.setFilters({ pattern_name: '', tier: '' })
}

async function submitForm(payload: PatternPayload) {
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
      title="Patrones"
      subtitle="Catálogo de patrones por tier, para entrevistas, competitiva o ambos."
    >
      <template #actions>
        <BaseButton icon="bi-plus-lg" icon-position="leading" @click="openCreate">
          Nuevo patrón
        </BaseButton>
      </template>
    </AppPageHeader>

    <BaseFilterBar v-if="store.status !== 'error'">
      <div class="min-w-0 flex-1 basis-65">
        <BaseSearchField
          id="pattern-search"
          :model-value="store.filters.pattern_name"
          label="Buscar por nombre"
          placeholder="p. ej. binary"
          @update:model-value="store.setFilters({ pattern_name: $event })"
        />
      </div>
      <div class="w-full sm:w-38">
        <BaseSelect
          id="pattern-tier-filter"
          label="Tier"
          placeholder="Todos"
          :options="TIER_OPTIONS"
          :model-value="store.filters.tier"
          @update:model-value="setTier"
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

    <BaseTableSkeleton v-if="showSkeleton" :rows="5" message="Cargando patrones…" />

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
          @click="store.load()"
        >
          Reintentar
        </BaseButton>
      </div>
    </div>

    <BaseEmptyState
      v-else-if="store.isEmpty && store.hasFilters"
      icon="bi-search"
      title="Sin resultados"
      description="Ningún patrón coincide con los filtros aplicados."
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
      icon="bi-diagram-3"
      title="Todavía no hay patrones"
      description="Crea el primer patrón para empezar a clasificar los problemas por tier."
    >
      <BaseButton icon="bi-plus-lg" icon-position="leading" @click="openCreate">
        Crear el primer patrón
      </BaseButton>
    </BaseEmptyState>

    <div
      v-else
      class="state-in"
      :aria-busy="refreshing"
      :class="refreshing ? 'opacity-60 transition-opacity' : ''"
    >
      <PatternsTable :patterns="store.items" @edit="openEdit" @remove="removing = $event">
        <template #footer>
          <BasePagination
            v-if="store.meta"
            :current-page="store.meta.current_page"
            :last-page="store.meta.last_page"
            :from="store.meta.from"
            :to="store.meta.to"
            :total="store.meta.total"
            item-label="patrones"
            @update:page="store.setFilters({ page: $event })"
          />
        </template>
      </PatternsTable>
    </div>

    <PatternFormModal
      :open="formOpen"
      :model="editing"
      :saving="store.saving"
      :field-errors="store.fieldErrors"
      :general-error="store.error"
      @submit="submitForm"
      @close="formOpen = false"
    />

    <ConfirmDialog
      :open="removing !== null"
      :title="`Eliminar «${removing?.pattern_name}»`"
      confirm-label="Eliminar patrón"
      :loading="store.saving"
      @confirm="confirmRemove"
      @close="removing = null"
    >
      Se eliminará el patrón y su vínculo con
      <span class="font-mono">{{ removing?.problems_per_pattern ?? 0 }}</span>
      problemas. Esta acción no se puede deshacer.
    </ConfirmDialog>
  </section>
</template>
