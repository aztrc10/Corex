<script setup lang="ts">
import { computed } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { sectionOf, type TourStep } from '@/features/onboarding/steps'

const props = defineProps<{
  step: TourStep
  index: number
  total: number
  isFirst: boolean
  isLast: boolean
}>()

defineEmits<{ next: []; prev: []; skip: [] }>()

const section = computed(() => sectionOf(props.step))

// 44px hit areas at every breakpoint, not only on touch. `BaseButton` is ~34px tall from `sm:`
// up, so the tour raises its floor rather than trusting the size prop.
const TARGET = 'min-h-11 min-w-11'
</script>

<template>
  <!-- Spacing on the 4px grid: 16 padding, 8 and 4 inside the text, 16 above the actions, 12
       between them. -->
  <div
    class="flex flex-col gap-4 rounded-lg border border-hairline bg-surface p-4 shadow-[0_14px_40px_rgba(11,28,48,0.18)]"
  >
    <!-- One group, announced together: where the user is, how far along, and what it means.
         8px inside the group, 16px to the actions — the gap between groups is twice the gap
         within one. -->
    <div aria-live="polite" class="flex flex-col gap-2">
      <div class="flex items-center justify-between gap-3">
        <!-- In the nav's own words and icon, and in its active colour: the nav is under the blur. -->
        <span
          v-if="section"
          class="flex min-w-0 items-center gap-2 text-micro font-semibold tracking-[0.08em] text-primary-accent uppercase"
        >
          <i :class="['bi', section.icon, 'text-xs']" aria-hidden="true" />
          <span class="truncate">{{ section.label }}</span>
        </span>
        <span class="tabular shrink-0 font-mono text-xs text-on-surface-variant">
          {{ index + 1 }}/{{ total }}
        </span>
      </div>
      <p>
        <span class="block text-sm leading-snug font-semibold text-pretty">{{ step.title }}</span>
        <span class="mt-1 block text-ui leading-snug text-pretty text-on-surface-variant">
          {{ step.body }}
        </span>
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-3">
      <BaseButton :class="['me-auto', TARGET]" variant="ghost" size="sm" @click="$emit('skip')">
        Saltar tutorial
      </BaseButton>
      <BaseButton v-if="!isFirst" :class="TARGET" variant="ghost" size="sm" @click="$emit('prev')">
        Volver
      </BaseButton>
      <!-- Removed on the interactive step rather than disabled: a disabled button invites a click
           and explains nothing. The second line of the copy says what to press instead. -->
      <BaseButton
        v-if="!step.interactive"
        data-primary
        :class="TARGET"
        size="sm"
        @click="$emit('next')"
      >
        {{ isLast ? 'Terminar' : 'Continuar' }}
      </BaseButton>
    </div>
  </div>
</template>
