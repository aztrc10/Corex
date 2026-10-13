<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue'
import BaseSkeleton from '@/shared/components/feedback/BaseSkeleton.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import { plural } from '@/shared/utils/format'
import { inGoal } from '@/shared/utils/practice'
import { safeInternalRedirect } from '@/shared/utils/redirect'
import KnownPatternsPicker from '@/features/practice/components/KnownPatternsPicker.vue'
import PracticeProfileForm from '@/features/practice/components/PracticeProfileForm.vue'
import { usePracticeStore } from '@/features/practice/stores/practiceStore'
import type { PracticeAnswers } from '@/features/practice/types/practice'
import { useRoadmapStore } from '@/features/roadmap/stores/roadmapStore'

const route = useRoute()
const router = useRouter()
const practice = usePracticeStore()
const roadmap = useRoadmapStore()

const step = ref<'profile' | 'known'>('profile')
const heading = ref<HTMLElement | null>(null)
const answers = ref<PracticeAnswers | null>(null)
const known = ref<number[]>([...(practice.profile?.known_pattern_ids ?? [])])

/** The catalogue of the goal just chosen: what there is to declare. */
const goalNodes = computed(() =>
  roadmap.nodes.filter((node) => inGoal(node, answers.value)),
)

async function finish(knownIds: number[]) {
  if (!answers.value) return

  const saved = await practice.save({ ...answers.value, known_pattern_ids: knownIds })
  if (!saved) return

  router.replace(safeInternalRedirect(route.query.redirect) ?? { name: 'dashboard' })
}

/** A new step is a new page to a screen reader: focus lands on its heading, at the top. */
async function goTo(next: 'profile' | 'known') {
  step.value = next
  await nextTick()
  heading.value?.focus()
}

// Someone just starting has nothing to declare: their first answers are all it takes.
function onProfile(value: PracticeAnswers) {
  answers.value = value
  practice.clearErrors()

  if (value.level === 'beginner') {
    finish([])

    return
  }

  if (roadmap.status !== 'ok') roadmap.load()
  goTo('known')
}
</script>

<template>
  <section class="flex flex-col gap-6">
    <header class="flex flex-col gap-2">
      <h1
        ref="heading"
        tabindex="-1"
        class="scroll-mt-4 text-xl font-bold tracking-tight text-balance outline-none"
      >
        {{ step === 'profile' ? 'Configura tu práctica' : '¿Qué patrones ya dominas?' }}
      </h1>
      <p class="max-w-[60ch] text-ui text-pretty text-on-surface-variant">
        <template v-if="step === 'profile'">
          Con esto te mostramos los patrones de tu objetivo y te sugerimos problemas de tus jueces y
          tu nivel. Puedes cambiarlo cuando quieras en Mi cuenta.
        </template>
        <template v-else>
          Marca los que podrías resolver hoy sin ayuda. No cuentan como practicados: te pediremos
          comprobarlos poco a poco, cada uno con un problema.
        </template>
      </p>
    </header>

    <template v-if="step === 'profile'">
      <BaseCard>
        <PracticeProfileForm
          form-id="practice-form"
          :initial="practice.profile"
          :field-errors="practice.fieldErrors"
          :general-error="practice.error"
          @submit="onProfile"
        />
      </BaseCard>

      <div class="flex justify-end">
        <BaseButton
          type="submit"
          form="practice-form"
          icon="bi-arrow-right"
          :loading="practice.saving"
          class="max-sm:w-full"
        >
          Continuar
        </BaseButton>
      </div>
    </template>

    <template v-else>
      <AlertMessage v-if="practice.error" :message="practice.error" />
      <AlertMessage
        variant="info"
        icon="bi-info-circle"
        title="Elige con cuidado: solo puedes marcarlos ahora."
        message="Después podrás cambiar tu objetivo, tu nivel o tus jueces, pero no agregar más patrones que dominas."
      />

      <BaseCard>
        <div
          v-if="roadmap.status === 'loading' && roadmap.nodes.length === 0"
          role="status"
          aria-live="polite"
          class="loading-in flex flex-col gap-3"
        >
          <BaseSkeleton v-for="row in 6" :key="row" height="2.75rem" rounded="md" />
          <span class="sr-only">Cargando los patrones…</span>
        </div>

        <div v-else-if="roadmap.status === 'error'" class="flex flex-col items-start gap-3">
          <AlertMessage :message="roadmap.error" icon="bi-exclamation-octagon" />
          <BaseButton
            variant="ghost"
            size="sm"
            icon="bi-arrow-clockwise"
            icon-position="leading"
            @click="roadmap.load()"
          >
            Reintentar
          </BaseButton>
        </div>

        <KnownPatternsPicker v-else v-model="known" :nodes="goalNodes" />
      </BaseCard>

      <!-- Stays in reach while the list scrolls by: the long list is the whole point of this step. -->
      <div
        class="sticky bottom-0 z-10 -mx-4 flex items-center justify-between gap-3 border-t border-hairline bg-surface/90 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-md sm:mx-0 sm:rounded-lg sm:border sm:pb-3"
      >
        <BaseButton
          variant="ghost"
          icon="bi-arrow-left"
          icon-position="leading"
          :disabled="practice.saving"
          @click="goTo('profile')"
        >
          Atrás
        </BaseButton>
        <div class="flex items-center gap-3">
          <!-- On a phone each tier already counts its own; the bar keeps room for both buttons. -->
          <p class="tabular hidden text-xs whitespace-nowrap text-on-surface-variant sm:block">
            {{ known.length }} {{ plural(known.length, 'marcado', 'marcados') }}
          </p>
          <BaseButton :loading="practice.saving" @click="finish(known)">
            {{ known.length ? 'Guardar y empezar' : 'Empezar sin marcar' }}
          </BaseButton>
        </div>
      </div>
    </template>
  </section>
</template>
