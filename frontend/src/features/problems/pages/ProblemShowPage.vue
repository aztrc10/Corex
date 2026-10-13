<script setup lang="ts">
import { watch } from 'vue'

import BaseEmptyState from '@/shared/components/feedback/BaseEmptyState.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { openProblemLabel, PLATFORM_LABEL } from '@/shared/utils/memory'
import { useProblemDetailStore } from '@/features/problems/stores/problemDetailStore'
import { reportProblemRoute } from '@/features/problems/utils/routes'

const props = defineProps<{ problem: string }>()

const store = useProblemDetailStore()
// Immediate: the previous problem never flashes before the new one starts loading.
watch(
  () => props.problem,
  (problem) => store.load(problem),
  { immediate: true },
)

const ACTION =
  'inline-flex h-11 w-full items-center justify-center gap-2 rounded-md px-4 text-ui transition sm:h-9 sm:w-auto'
</script>

<template>
  <div
    v-if="!store.isLoaded(problem) && store.status !== 'error'"
    role="status"
    aria-live="polite"
    class="loading-in flex flex-col gap-4"
  >
    <BaseSkeleton width="14rem" height="1.5rem" rounded="md" />
    <BaseSkeleton height="6rem" rounded="md" />
    <span class="sr-only">Cargando el problema…</span>
  </div>

  <BaseEmptyState
    v-else-if="!store.problem && store.notFound"
    icon="bi-code-square"
    tone="danger"
    title="Este problema no existe"
    description="El problema solicitado no existe o cambió de nombre."
  >
    <BaseButton
      variant="ghost"
      icon="bi-arrow-left"
      icon-position="leading"
      :to="{ name: 'problems' }"
    >
      Volver a Problemas
    </BaseButton>
  </BaseEmptyState>

  <BaseEmptyState
    v-else-if="!store.problem"
    icon="bi-exclamation-triangle"
    tone="danger"
    title="No pudimos cargar este problema"
    :description="store.error || 'El servicio no respondió. Inténtalo otra vez en un momento.'"
  >
    <BaseButton
      variant="ghost"
      size="sm"
      icon="bi-arrow-clockwise"
      icon-position="leading"
      @click="store.load(problem)"
    >
      Reintentar
    </BaseButton>
  </BaseEmptyState>

  <section v-else class="state-in flex flex-col gap-4" :aria-busy="store.status === 'loading'">
    <header class="flex flex-col gap-4">
      <RouterLink
        :to="{ name: 'problems' }"
        class="-my-2 inline-flex min-h-11 items-center gap-2 self-start text-xs text-on-surface-variant transition hover:text-on-surface sm:my-0 sm:min-h-0"
      >
        <i class="bi bi-chevron-left text-micro" aria-hidden="true" />
        Problemas
      </RouterLink>

      <div class="flex flex-wrap items-end justify-between gap-5">
        <div class="min-w-0">
          <h1 tabindex="-1" class="text-xl font-bold tracking-tight outline-none">
            {{ store.problem.problem_name }}
          </h1>
          <div class="mt-3 flex flex-wrap items-center gap-2 text-ui text-on-surface-variant">
            <span v-if="store.problem.platform">{{ PLATFORM_LABEL[store.problem.platform] }}</span>
            <DifficultyBadge
              v-if="store.problem.difficulty"
              :difficulty="store.problem.difficulty"
              :rating="store.problem.rating"
              shape="pill"
            />
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 max-sm:w-full">
          <a
            v-if="store.problem.url"
            :href="store.problem.url"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="openProblemLabel(store.problem.problem_name, store.problem.platform)"
            :class="[
              ACTION,
              'border border-hairline bg-surface text-on-surface-variant hover:border-hairline-hover hover:text-on-surface',
            ]"
          >
            <i class="bi bi-box-arrow-up-right text-xs" aria-hidden="true" />
            Abrir problema
          </a>
          <RouterLink
            :to="reportProblemRoute(store.problem.slug)"
            :class="[
              ACTION,
              'border border-white/10 bg-primary font-medium text-on-primary hover:bg-primary-hover active:bg-primary-active',
            ]"
          >
            <i class="bi bi-plus-lg text-xs" aria-hidden="true" />
            Registrar intento
          </RouterLink>
        </div>
      </div>
    </header>

    <div class="flex flex-col gap-3 rounded-lg border border-hairline bg-surface card-depth px-4 py-4">
      <h2 class="field-label">Descripción</h2>
      <p class="text-ui leading-relaxed text-pretty text-on-surface-variant">
        {{ store.problem.description || 'Sin descripción.' }}
      </p>
    </div>

    <div class="flex flex-col gap-3 rounded-lg border border-hairline bg-surface card-depth px-4 py-4">
      <h2 class="field-label">Patrones con los que se practica</h2>
      <div class="flex flex-wrap items-center gap-3">
        <RouterLink
          v-for="pattern in store.problem.patterns"
          :key="pattern.id"
          :to="{ name: 'patterns.show', params: { pattern: pattern.slug } }"
          class="touch-target focus-ring inline-flex items-center gap-2 rounded-lg border border-hairline py-1 pr-3 pl-1 text-xs text-primary-accent transition-[border-color,background-color] duration-150 hover:border-hairline-hover hover:bg-on-surface/5"
        >
          <TierChip :tier="pattern.tier" />
          {{ pattern.pattern_name }}
        </RouterLink>
      </div>
    </div>
  </section>
</template>
