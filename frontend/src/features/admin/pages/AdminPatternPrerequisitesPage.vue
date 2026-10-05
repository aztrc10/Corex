<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'

import BaseTable from '@/shared/components/data/BaseTable.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import type { TableColumn } from '@/shared/components/data/types'
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import ConfirmDialog from '@/shared/components/feedback/ConfirmDialog.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import type { BreadcrumbItem } from '@/shared/components/navigation/AppPageHeader.vue'
import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { useToast } from '@/shared/composables/useToast'
import PrerequisitePickerModal from '@/features/admin/components/PrerequisitePickerModal.vue'
import { useAdminPatternsStore } from '@/features/admin/stores/adminPatternsStore'
import { useAdminPrerequisitesStore } from '@/features/admin/stores/adminPrerequisitesStore'
import type { Pattern } from '@/features/admin/types/admin'

const props = defineProps<{ pattern: string }>()

const store = useAdminPrerequisitesStore()
const patternsStore = useAdminPatternsStore()
const toast = useToast()

const pickerOpen = ref(false)
const replacing = ref<Pattern | null>(null)
const removing = ref<Pattern | null>(null)

onMounted(() => {
  store.loadForPattern(props.pattern)
  patternsStore.loadOptions()
})
watch(
  () => props.pattern,
  (value) => store.loadForPattern(value),
)

const breadcrumb = computed<BreadcrumbItem[]>(() => [
  { label: 'Patrones', to: { name: 'admin.patterns' } },
  { label: props.pattern, mono: true },
  { label: 'Prerrequisitos' },
])

const columns: TableColumn[] = [
  { key: 'pattern_name', label: 'Patrón requerido' },
  { key: 'tier', label: 'Tier' },
  { key: 'description', label: 'Descripción', muted: true, truncate: true, maxWidth: '20.625rem' },
  { key: 'actions', label: 'Acciones', align: 'right' },
]

const showSkeleton = computed(
  () => store.items.length === 0 && (store.status === 'loading' || store.status === 'idle'),
)
const refreshing = computed(() => store.status === 'loading' && store.items.length > 0)

// A failed write leaves the list intact: surface it as a banner, not a dead end.
const actionError = computed(() =>
  store.status === 'error' || pickerOpen.value ? '' : store.error,
)

function nameOf(id: number): string {
  return patternsStore.options.find((option) => option.id === id)?.pattern_name ?? ''
}

function openAdd() {
  replacing.value = null
  store.clearFieldErrors()
  pickerOpen.value = true
}

function openReplace(prerequisite: Pattern) {
  replacing.value = prerequisite
  store.clearFieldErrors()
  pickerOpen.value = true
}

async function submitPicker(prerequisiteId: number) {
  const current = replacing.value
  const result = current
    ? await store.replace(current.slug, prerequisiteId)
    : await store.add(prerequisiteId)
  if (result === false) return

  pickerOpen.value = false
  toast.success(
    result,
    current
      ? `${current.pattern_name} se cambió por ${nameOf(prerequisiteId)}.`
      : `${store.patternName} ahora requiere ${nameOf(prerequisiteId)}.`,
  )
}

async function confirmRemove() {
  const target = removing.value
  if (!target) return

  const result = await store.remove(target.slug)
  removing.value = null
  if (result !== false) {
    toast.success(result, `${target.pattern_name} sigue existiendo como patrón.`)
  }
}
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader :title="`Prerrequisitos de ${store.patternName}`" :breadcrumbs="breadcrumb">
      <template v-if="store.patternDetail" #subtitle>
        <BaseBadge mono>T{{ store.patternDetail.tier }}</BaseBadge>
        <span>Los usuarios verán estos patrones como paso previo recomendado.</span>
      </template>
      <template v-if="!store.notFound" #actions>
        <BaseButton icon="bi-plus-lg" icon-position="leading" @click="openAdd">
          Agregar prerrequisito
        </BaseButton>
      </template>
    </AppPageHeader>

    <AlertMessage
      v-if="actionError"
      :message="actionError"
      icon="bi-exclamation-octagon"
      dismissible
      :auto-dismiss-ms="8000"
      @dismiss="store.clearError()"
    />

    <BaseTableSkeleton v-if="showSkeleton" :rows="3" message="Cargando prerrequisitos…" />

    <BaseEmptyState
      v-else-if="store.notFound"
      tone="danger"
      icon="bi-slash-circle"
      title="Ese patrón ya no existe"
      description="Puede que se haya eliminado o que el enlace esté mal escrito."
    >
      <BaseButton
        variant="ghost"
        size="sm"
        icon="bi-arrow-left"
        icon-position="leading"
        @click="$router.push({ name: 'admin.patterns' })"
      >
        Volver a patrones
      </BaseButton>
    </BaseEmptyState>

    <div v-else-if="store.status === 'error'" class="state-in flex flex-col gap-3">
      <AlertMessage
        title="No se pudieron cargar los prerrequisitos."
        :message="store.error"
        icon="bi-exclamation-octagon"
      />
      <div
        class="flex flex-col items-center gap-3 rounded-lg border border-hairline bg-surface px-6 py-8 text-center"
      >
        <p class="text-ui text-on-surface-variant">La lista no se ha podido mostrar.</p>
        <BaseButton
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

    <BaseEmptyState
      v-else-if="store.isEmpty"
      icon="bi-diagram-2"
      title="Sin prerrequisitos"
      :description="`«${store.patternName}» se puede practicar directamente. Agrega un prerrequisito si conviene dominar otro patrón antes.`"
    >
      <BaseButton icon="bi-plus-lg" icon-position="leading" @click="openAdd">
        Agregar prerrequisito
      </BaseButton>
    </BaseEmptyState>

    <div
      v-else
      class="state-in"
      :aria-busy="refreshing"
      :class="refreshing ? 'opacity-60 transition-opacity' : ''"
    >
      <BaseTable
        :columns="columns"
        :rows="store.items"
        row-key="id"
        caption="Prerrequisitos del patrón"
        min-width="45rem"
      >
        <template #cell-pattern_name="{ row }">
          <span class="block font-semibold">{{ row.pattern_name }}</span>
          <span class="mt-1 block font-mono text-xs text-on-surface-variant">
            {{ row.slug }}
          </span>
        </template>

        <template #cell-tier="{ row }">
          <BaseBadge mono>T{{ row.tier }}</BaseBadge>
        </template>

        <template #cell-actions="{ row }">
          <div class="flex justify-end gap-2">
            <BaseButton
              variant="ghost"
              size="sm"
              icon="bi-arrow-left-right"
              icon-position="leading"
              @click="openReplace(row)"
            >
              Reemplazar
            </BaseButton>
            <BaseButton
              variant="ghost"
              size="sm"
              tone="danger"
              icon="bi-x-lg"
              icon-position="leading"
              @click="removing = row"
            >
              Quitar
            </BaseButton>
          </div>
        </template>

        <template #footer>
          <p class="px-4 py-3 text-xs text-on-surface-variant">
            <span class="tabular font-mono">{{ store.items.length }}</span>
            {{ store.items.length === 1 ? 'prerrequisito' : 'prerrequisitos' }} · quitar uno solo
            elimina el vínculo, el patrón se conserva
          </p>
        </template>
      </BaseTable>
    </div>

    <PrerequisitePickerModal
      :open="pickerOpen"
      :pattern="store.patternDetail"
      :candidates="patternsStore.options"
      :assigned-ids="store.assignedIds"
      :current="replacing"
      :saving="store.saving"
      :field-errors="store.fieldErrors"
      :general-error="store.error"
      @submit="submitPicker"
      @close="pickerOpen = false"
    />

    <ConfirmDialog
      :open="removing !== null"
      icon="bi-x-lg"
      :title="`Quitar «${removing?.pattern_name}» como prerrequisito`"
      confirm-label="Quitar prerrequisito"
      :loading="store.saving"
      @confirm="confirmRemove"
      @close="removing = null"
    >
      «{{ store.patternName }}» dejará de requerirlo. El patrón «{{ removing?.pattern_name }}»
      seguirá existiendo con sus problemas intactos.
      <span
        class="mt-3 flex items-center gap-2 rounded-lg border border-hairline bg-on-surface/5 px-3 py-3 text-xs"
      >
        <i class="bi bi-info-circle text-xs" aria-hidden="true" />
        Solo se elimina el vínculo entre los dos patrones.
      </span>
    </ConfirmDialog>
  </section>
</template>
