<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import ConfirmDialog from '@/shared/components/feedback/ConfirmDialog.vue'
import AppPageHeader from '@/shared/components/navigation/AppPageHeader.vue'
import BasePagination from '@/shared/components/data/BasePagination.vue'
import BaseTableSkeleton from '@/shared/components/data/BaseTableSkeleton.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { useToast } from '@/shared/composables/useToast'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { plural } from '@/shared/utils/format'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import CandidateApprovalModal from '@/features/admin/components/CandidateApprovalModal.vue'
import { useAdminCandidatesStore } from '@/features/admin/stores/adminCandidatesStore'
import { useAdminPatternsStore } from '@/features/admin/stores/adminPatternsStore'
import type { CandidateApprovalPayload, ProblemCandidate } from '@/features/admin/types/admin'

const store = useAdminCandidatesStore()
const patternsStore = useAdminPatternsStore()
const toast = useToast()

const approving = ref<ProblemCandidate | null>(null)
const rejecting = ref<ProblemCandidate | null>(null)

onMounted(() => {
  store.load(1)
  patternsStore.loadOptions()
})

const showSkeleton = computed(
  () => store.items.length === 0 && (store.status === 'loading' || store.status === 'idle'),
)
const refreshing = computed(() => store.status === 'loading' && store.items.length > 0)
// While the approval modal is open it shows its own errors; the page shows the rest.
const actionError = computed(() =>
  store.status === 'error' || approving.value ? '' : store.error,
)

function day(iso: string): string {
  const date = parseApiDate(iso)

  return date ? formatDayMonth(date) : '—'
}

/** Share of the reporters who chose the pattern, for the vote bar. */
function share(candidate: ProblemCandidate, votes: number): string {
  return `${Math.round((votes / Math.max(candidate.reporters, 1)) * 100)}%`
}

function openApprove(candidate: ProblemCandidate) {
  store.fieldErrors = {}
  store.clearError()
  approving.value = candidate
}

/** An error the modal already showed must not turn up on the page once it is dismissed. */
function closeApprove() {
  approving.value = null
  store.clearError()
}

async function submitApproval(payload: CandidateApprovalPayload) {
  const target = approving.value
  if (!target) return

  const result = await store.approve(target.id, payload)
  if (result !== false) {
    approving.value = null
    toast.success(result)
  } else if (store.errorStatus === 409) {
    approving.value = null
  }
}

async function confirmReject() {
  const target = rejecting.value
  if (!target) return

  const result = await store.reject(target.id)
  rejecting.value = null
  if (result !== false) toast.success(result)
}
</script>

<template>
  <section class="flex flex-col gap-4">
    <AppPageHeader
      title="Candidatos"
      subtitle="Problemas fuera del catálogo que reportaron varios usuarios. Apruébalos para agregarlos al catálogo, o recházalos."
    />

    <AlertMessage
      v-if="actionError"
      :title="store.errorTitle"
      :message="actionError"
      icon="bi-exclamation-octagon"
      dismissible
      :auto-dismiss-ms="8000"
      @dismiss="store.clearError()"
    />

    <BaseTableSkeleton v-if="showSkeleton" :rows="4" message="Cargando candidatos…" />

    <div v-else-if="store.status === 'error'" class="state-in flex flex-col gap-3">
      <AlertMessage
        :title="store.errorTitle"
        :message="store.error"
        icon="bi-exclamation-octagon"
      />
      <div
        class="flex flex-col items-center gap-3 rounded-lg border border-hairline bg-surface card-depth px-6 py-8 text-center"
      >
        <p class="text-ui text-on-surface-variant">La bandeja no se ha podido mostrar.</p>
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
      v-else-if="store.isEmpty"
      icon="bi-inboxes"
      title="No hay candidatos"
      description="Aparecerán aquí los problemas fuera del catálogo que reporten varios usuarios distintos."
    />

    <div
      v-else
      class="state-in flex flex-col gap-3"
      :aria-busy="refreshing"
      :class="refreshing ? 'opacity-60 transition-opacity' : ''"
    >
      <ul class="flex flex-col gap-3" aria-label="Candidatos pendientes">
        <li
          v-for="candidate in store.items"
          :key="candidate.id"
          class="flex flex-col gap-4 rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
        >
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="text-sm font-semibold">{{ candidate.suggested_name }}</p>
              <a
                :href="candidate.url"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-1 inline-flex items-center gap-1 text-xs text-primary-accent hover:underline max-sm:touch-target"
              >
                {{ PLATFORM_LABEL[candidate.platform] }}
                <span class="tabular font-mono">{{ candidate.external_id }}</span>
                <i class="bi bi-box-arrow-up-right text-micro" aria-hidden="true" />
              </a>
            </div>
            <div class="text-right text-xs text-on-surface-variant">
              <p>
                <span class="tabular font-mono text-sm font-semibold text-on-surface">{{
                  candidate.reporters
                }}</span>
                {{ plural(candidate.reporters, 'usuario', 'usuarios') }}
              </p>
              <p class="tabular font-mono">
                {{ day(candidate.first_reported_at) }} – {{ day(candidate.last_reported_at) }}
              </p>
            </div>
          </div>

          <ul
            class="flex flex-col gap-2"
            :aria-label="`Votos por patrón de ${candidate.suggested_name}`"
          >
            <li
              v-for="vote in candidate.votes"
              :key="vote.pattern.id"
              class="grid grid-cols-[minmax(0,12rem)_minmax(0,1fr)_auto] items-center gap-3 text-xs"
            >
              <span class="flex min-w-0 items-center gap-2">
                <TierChip :tier="vote.pattern.tier" />
                <span class="truncate">{{ vote.pattern.pattern_name }}</span>
              </span>
              <span class="h-1.5 overflow-hidden rounded-full bg-on-surface/8" aria-hidden="true">
                <span
                  class="block h-full rounded-full bg-primary"
                  :style="{ width: share(candidate, vote.votes) }"
                />
              </span>
              <span class="tabular font-mono text-on-surface-variant">
                {{ vote.votes }} {{ plural(vote.votes, 'voto', 'votos') }}
              </span>
            </li>
          </ul>

          <div class="flex flex-wrap justify-end gap-2">
            <BaseButton
              variant="ghost"
              size="sm"
              :disabled="store.saving"
              @click="rejecting = candidate"
            >
              Rechazar
            </BaseButton>
            <BaseButton
              size="sm"
              icon="bi-check2"
              icon-position="leading"
              :disabled="store.saving"
              @click="openApprove(candidate)"
            >
              Aprobar
            </BaseButton>
          </div>
        </li>
      </ul>

      <BasePagination
        v-if="store.meta && store.meta.last_page > 1"
        class="rounded-lg border border-hairline bg-surface card-depth"
        :current-page="store.meta.current_page"
        :last-page="store.meta.last_page"
        :from="store.meta.from"
        :to="store.meta.to"
        :total="store.meta.total"
        item-label="candidatos"
        @update:page="store.load($event)"
      />
    </div>

    <CandidateApprovalModal
      :open="approving !== null"
      :candidate="approving"
      :pattern-options="patternsStore.options"
      :saving="store.saving"
      :field-errors="store.fieldErrors"
      :general-error="store.error"
      @submit="submitApproval"
      @close="closeApprove"
    />

    <ConfirmDialog
      :open="rejecting !== null"
      :title="`Rechazar «${rejecting?.suggested_name}»`"
      confirm-label="Rechazar candidato"
      :loading="store.saving"
      @confirm="confirmReject"
      @close="rejecting = null"
    >
      Saldrá de la bandeja para siempre. Los reportes de los usuarios se conservan como su historial.
    </ConfirmDialog>
  </section>
</template>
