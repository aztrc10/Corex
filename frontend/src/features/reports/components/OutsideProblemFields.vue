<script setup lang="ts">
import { computed } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseInput from '@/shared/components/ui/BaseInput.vue'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import type { ProblemLookup } from '@/features/problems/types/problems'
import type { ProblemOption } from '@/features/reports/types/reports'

const props = defineProps<{
  url: string
  title: string
  lookup: ProblemLookup | null
  lookupStatus: 'idle' | 'loading' | 'ok' | 'error'
  lookupError: string
  urlError?: string
  titleError?: string
  /** The judge's rating, asked only for a Codeforces or AtCoder problem outside the catalog. */
  rating: string
  ratingError?: string
}>()

const emit = defineEmits<{
  'update:url': [value: string]
  'update:title': [value: string]
  'update:rating': [value: string]
  /** Back to the catalog search. */
  catalog: []
  /** The link turned out to be a catalog problem, and the user chose to report it as such. */
  useCatalogProblem: [problem: ProblemOption]
}>()

/** The name a recognized link gives the problem; it stands in for an empty name field. */
const linkName = computed(() =>
  props.lookupStatus === 'ok' ? (props.lookup?.suggested_name ?? '') : '',
)

/** The judge of a recognized link outside the catalog, when it rates its problems. */
const ratedJudge = computed(() => {
  const platform = props.lookupStatus === 'ok' && !props.lookup?.problem ? props.lookup?.platform : null

  return platform === 'codeforces' || platform === 'atcoder' ? platform : null
})

// Codeforces prints the rating on the problem; AtCoder has none, so its estimate comes from
// AtCoder Problems.
const ratingHint = computed(() =>
  ratedJudge.value === 'atcoder'
    ? 'Opcional · la dificultad que estima AtCoder Problems.'
    : 'Opcional · el que muestra Codeforces en el problema.',
)

// The hint names the fallback too: screen readers do not reliably announce a placeholder.
const titleHint = computed(() => {
  if (!props.url) return 'Obligatorio si no pegas un link.'

  return linkName.value
    ? `Opcional: si lo dejas vacío usamos «${linkName.value}».`
    : 'Opcional: si lo dejas vacío usamos el del link.'
})
</script>

<template>
  <section
    class="rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
    aria-labelledby="problem-step"
  >
    <div class="flex flex-wrap items-baseline justify-between gap-3">
      <h2 id="problem-step" class="flex items-baseline gap-2 text-sm font-semibold">
        <span class="tabular font-mono text-xs text-on-surface-variant">01</span>
        Problema fuera del catálogo
      </h2>
      <BaseButton variant="ghost" size="sm" @click="emit('catalog')">
        Buscar en el catálogo
      </BaseButton>
    </div>

    <div class="mt-3 flex flex-col gap-4">
      <div class="flex flex-col gap-2">
        <BaseInput
          id="report-problem-url"
          label="Link del problema"
          placeholder="https://codeforces.com/problemset/problem/1850/A"
          inputmode="url"
          autocomplete="off"
          :model-value="url"
          :error="urlError || (lookupStatus === 'error' ? lookupError : '')"
          @update:model-value="emit('update:url', $event)"
        />
        <!-- Always mounted: a live region created together with its text is often not read. -->
        <div aria-live="polite">
          <p v-if="lookupStatus === 'loading'" class="text-xs text-on-surface-variant">
            Revisando el link…
          </p>
          <p
            v-else-if="lookupStatus === 'ok' && lookup && !lookup.problem"
            class="flex flex-wrap items-center gap-2 text-xs text-on-surface-variant"
          >
            <i class="bi bi-check-circle text-success" aria-hidden="true" />
            <span>
              {{ PLATFORM_LABEL[lookup.platform] }}
              <span class="tabular font-mono text-on-surface">{{ lookup.external_id }}</span>
            </span>
          </p>
          <div
            v-else-if="lookupStatus === 'ok' && lookup?.problem"
            class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-hairline bg-surface-2/60 px-3 py-2"
          >
            <p class="text-xs">
              <span class="font-semibold">{{ lookup.problem.problem_name }}</span> ya está en el
              catálogo.
            </p>
            <BaseButton size="sm" @click="emit('useCatalogProblem', lookup.problem)">
              Usar el del catálogo
            </BaseButton>
          </div>
          <!-- Shown by the field itself; repeated here only so it is announced. -->
          <p v-else-if="lookupStatus === 'error'" class="sr-only">{{ lookupError }}</p>
          <p
            v-else-if="lookupStatus === 'idle' && !urlError"
            class="text-xs text-on-surface-variant"
          >
            De LeetCode, Codeforces, AtCoder o CSES. Si es de otro sitio, déjalo vacío y escribe
            solo su nombre.
          </p>
        </div>
      </div>

      <BaseInput
        id="report-problem-title"
        label="Nombre del problema"
        :placeholder="linkName || 'p. ej. To My Critics'"
        maxlength="150"
        :model-value="title"
        :error="titleError"
        :hint="titleHint"
        @update:model-value="emit('update:title', $event)"
      />

      <BaseInput
        v-if="ratedJudge"
        id="report-problem-rating"
        label="Rating del problema"
        type="number"
        inputmode="numeric"
        min="0"
        max="4000"
        step="1"
        mono
        :placeholder="ratedJudge === 'atcoder' ? '1200' : '1600'"
        :model-value="rating"
        :error="ratingError"
        :hint="ratingHint"
        class="sm:max-w-[16rem]"
        @update:model-value="emit('update:rating', $event)"
      />
    </div>
  </section>
</template>
