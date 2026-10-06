<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

import BaseInput from '@/shared/components/ui/BaseInput.vue'
import { PLATFORM_LABEL } from '@/shared/utils/memory'
import { useProblemLookupStore } from '@/features/problems/stores/problemLookupStore'
import { reportOutsideRoute } from '@/features/problems/utils/routes'

const LOOKUP_DELAY_MS = 400

/** A link that looks like the primary BaseButton. */
const PRIMARY_LINK =
  'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md border border-white/10 bg-primary px-4 text-ui font-medium text-on-primary transition hover:bg-primary-hover active:bg-primary-active sm:min-h-10 sm:w-auto'

const lookup = useProblemLookupStore()
const url = ref('')
let lookupTimer: ReturnType<typeof setTimeout> | undefined

// Waits for the user to stop typing before asking what the link is. The answer for the previous
// link is dropped right away, so its button never points somewhere the new link does not.
watch(url, (value) => {
  clearTimeout(lookupTimer)
  lookup.clear()
  if (!value.trim()) return

  lookupTimer = setTimeout(() => lookup.run(value), LOOKUP_DELAY_MS)
})

// A lookup left over from an earlier visit must not greet an empty field.
onMounted(() => lookup.clear())
onBeforeUnmount(() => clearTimeout(lookupTimer))

/** One sentence for the live region, so screen readers hear every change of the answer. */
const message = computed(() => {
  if (lookup.status === 'loading') return 'Revisando el link…'
  if (lookup.status === 'error') return lookup.error
  if (lookup.status !== 'ok' || !lookup.result) return ''

  return lookup.result.problem
    ? `${lookup.result.problem.problem_name} ya está en el catálogo.`
    : `${PLATFORM_LABEL[lookup.result.platform]} ${lookup.result.external_id} no está en el catálogo. Puedes registrar tu intento igual.`
})
</script>

<template>
  <section
    class="flex flex-col gap-3 rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
    aria-labelledby="problem-lookup-title"
  >
    <div>
      <h2 id="problem-lookup-title" class="text-sm font-semibold">¿Tienes un link?</h2>
      <p class="mt-1 text-xs text-on-surface-variant">
        Pega el link de LeetCode, Codeforces, AtCoder o CSES y te decimos si ya está en el catálogo.
      </p>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
      <div class="min-w-0 flex-1">
        <BaseInput
          id="problem-lookup-url"
          v-model="url"
          label="Link del problema"
          placeholder="https://codeforces.com/problemset/problem/1850/A"
          inputmode="url"
          autocomplete="off"
          :error="lookup.status === 'error' ? lookup.error : ''"
        />
      </div>
      <div v-if="lookup.status === 'ok' && lookup.result" class="flex sm:pt-7">
        <RouterLink
          v-if="lookup.result.problem"
          :to="{ name: 'problems.show', params: { problem: lookup.result.problem.slug } }"
          :class="PRIMARY_LINK"
        >
          Ver problema
          <i class="bi bi-arrow-right text-xs" aria-hidden="true" />
        </RouterLink>
        <RouterLink v-else :to="reportOutsideRoute(lookup.result.url)" :class="PRIMARY_LINK">
          Reportarlo
          <i class="bi bi-arrow-right text-xs" aria-hidden="true" />
        </RouterLink>
      </div>
    </div>

    <p
      aria-live="polite"
      class="text-xs"
      :class="lookup.status === 'error' ? 'sr-only' : 'text-on-surface-variant'"
    >
      {{ message }}
    </p>
  </section>
</template>
