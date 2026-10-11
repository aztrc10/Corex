<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import TierChip from '@/shared/components/ui/TierChip.vue'
import { formatDayMonth, parseApiDate } from '@/shared/utils/date'
import { PLATFORM_LABEL, STRENGTH_LABEL } from '@/shared/utils/memory'
import { tierLabel } from '@/shared/utils/tier'
import { TONE_FILL } from '@/shared/utils/tone'
import { usePracticeStore } from '@/features/practice/stores/practiceStore'
import { useRoadmapStore } from '@/features/roadmap/stores/roadmapStore'
import { ROADMAP_STRENGTH_TONE } from '@/features/roadmap/utils/tone'
import type { RatedJudge, RatingReminder } from 'types/practice'

/**
 * How far a competitive user is on the way to their target tier (`roadmapStore.goalProgress`). It
 * also reminds them to check a rating that looks behind; Corex never asks the judge, the user checks
 * it there and types it in.
 */
const props = defineProps<{ ratingCheck: RatingReminder[] }>()

const JUDGE_SITE: Record<RatedJudge, string> = {
  codeforces: 'https://codeforces.com',
  atcoder: 'https://atcoder.jp',
}

const practice = usePracticeStore()
const roadmap = useRoadmapStore()

onMounted(() => roadmap.load())

const profile = computed(() => practice.profile)

const progress = computed(() => roadmap.goalProgress)

/** The strengths that count, in the roadmap's own colors and words. */
const SOLID_FILL = TONE_FILL[ROADMAP_STRENGTH_TONE.solid]
const GROWING_FILL = TONE_FILL[ROADMAP_STRENGTH_TONE.growing]

const share = (count: number, total: number) => `${(count / total) * 100}%`

const missingLabel = (missing: number) => (missing === 1 ? 'falta 1' : `faltan ${missing}`)

const nextDue = computed(() => {
  const due = parseApiDate(progress.value.next?.due)

  return due ? formatDayMonth(due) : null
})

const hasRating = computed(() => Object.keys(profile.value?.ratings ?? {}).length > 0)

const kept = ref(false)
const reminders = computed(() => (kept.value ? [] : props.ratingCheck))

async function keepRatings() {
  if (await practice.confirmRatings()) kept.value = true
}
</script>

<template>
  <BaseCard
    v-if="profile?.goal === 'competitive' && progress.tiers.length > 0"
    data-tour="goal-card"
    :padded="false"
  >
    <div class="flex flex-wrap items-baseline justify-between gap-2 px-4 pt-4 pb-3">
      <h2 class="text-sm font-semibold">Tu meta · {{ tierLabel(profile.target_tier ?? 5) }}</h2>
      <RouterLink
        :to="{ name: 'roadmap' }"
        class="flex items-center gap-1 text-xs font-semibold text-primary-accent hover:underline max-sm:touch-target"
      >
        Ver roadmap
        <i class="bi bi-arrow-right" aria-hidden="true" />
      </RouterLink>
    </div>

    <ul class="flex flex-col gap-3 border-t border-hairline px-4 py-3">
      <li
        v-for="row in progress.tiers"
        :key="row.tier"
        class="grid grid-cols-[auto_1fr_auto] items-center gap-3"
      >
        <TierChip :tier="row.tier" />
        <span class="flex h-1.5 overflow-hidden rounded-xs bg-on-surface/10" aria-hidden="true">
          <span :class="['h-full', SOLID_FILL]" :style="{ width: share(row.solid, row.total) }" />
          <span
            :class="['h-full', GROWING_FILL]"
            :style="{ width: share(row.growing, row.total) }"
          />
        </span>
        <span
          class="flex items-center gap-1.5 text-xs whitespace-nowrap"
          :class="row === progress.current ? 'text-on-surface' : 'text-on-surface-variant'"
        >
          <span class="sr-only">
            {{ row.firm }} de {{ row.total }}{{
              row.missing === 0 ? ', alcanzado' : row === progress.current ? `, ${missingLabel(row.missing)}` : ''
            }}
          </span>
          <i v-if="row.missing === 0" class="bi bi-check2 text-success" aria-hidden="true" />
          <span class="tabular font-mono" aria-hidden="true">{{ row.firm }}/{{ row.total }}</span>
          <span v-if="row === progress.current" class="font-semibold" aria-hidden="true">
            · {{ missingLabel(row.missing) }}
          </span>
        </span>
      </li>
    </ul>

    <div
      class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-t border-hairline px-4 py-3 text-xs text-on-surface-variant"
    >
      <p v-if="progress.next" class="flex flex-wrap items-center gap-1">
        <i class="bi bi-arrow-right-circle text-primary-accent" aria-hidden="true" />
        {{ nextDue ? 'Repasa' : 'Practica' }}
        <RouterLink
          :to="{ name: 'patterns.show', params: { pattern: progress.next.slug } }"
          class="font-semibold text-primary-accent hover:underline"
        >
          {{ progress.next.name }}
        </RouterLink>
        <span v-if="nextDue">· {{ nextDue }}</span>
      </p>
      <p v-else class="flex items-center gap-1 font-semibold text-success">
        <i class="bi bi-trophy" aria-hidden="true" />
        Meta alcanzada
      </p>
      <p class="flex items-center gap-3">
        Cuentan:
        <span class="inline-flex items-center gap-1">
          <span :class="['inline-block size-2 rounded-full', GROWING_FILL]" aria-hidden="true" />
          {{ STRENGTH_LABEL.growing }}
        </span>
        <span class="inline-flex items-center gap-1">
          <span :class="['inline-block size-2 rounded-full', SOLID_FILL]" aria-hidden="true" />
          {{ STRENGTH_LABEL.solid }}
        </span>
      </p>
    </div>

    <p
      v-if="!hasRating"
      class="border-t border-hairline px-4 py-3 text-xs text-pretty text-on-surface-variant"
    >
      Agrega tu rating de Codeforces o AtCoder en
      <RouterLink :to="{ name: 'account' }" class="font-semibold text-primary-accent hover:underline">
        Mi cuenta
      </RouterLink>
      para que te sugiramos problemas a tu medida.
    </p>

    <div
      v-for="reminder in reminders"
      :key="reminder.platform"
      class="flex flex-col gap-3 border-t border-hairline bg-primary/5 px-4 py-3"
    >
      <p class="text-xs text-pretty text-on-surface">
        Resolviste {{ reminder.solved_above }} problemas de {{ PLATFORM_LABEL[reminder.platform] }}
        de {{ reminder.above }} o más desde tu última actualización. ¿Tu rating sigue en
        {{ reminder.rating }}?
        <a
          :href="JUDGE_SITE[reminder.platform]"
          target="_blank"
          rel="noopener noreferrer"
          class="font-semibold text-primary-accent hover:underline"
        >
          Consúltalo en {{ PLATFORM_LABEL[reminder.platform] }}
          <i class="bi bi-box-arrow-up-right text-micro" aria-hidden="true" />
        </a>
        y actualízalo a mano.
      </p>
      <div class="flex flex-wrap gap-2">
        <BaseButton size="sm" :to="{ name: 'account' }">Actualizar en Mi cuenta</BaseButton>
        <BaseButton variant="ghost" size="sm" :loading="practice.saving" @click="keepRatings">
          Sigue igual
        </BaseButton>
      </div>
    </div>
  </BaseCard>
</template>
