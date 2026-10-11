<script setup lang="ts">
import { computed } from 'vue'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { tierLabel } from '@/shared/utils/tier'
import type { RoadmapNode } from '@/features/roadmap/types/roadmap'

/**
 * The patterns of the user's goal, one fieldset per tier, to mark the ones they already know. A
 * whole tier can be marked at once: someone who competes knows most of the foundations.
 */
const props = defineProps<{ nodes: RoadmapNode[]; modelValue: number[] }>()

const emit = defineEmits<{ 'update:modelValue': [value: number[]] }>()

const picked = computed(() => new Set(props.modelValue))

const inLearningOrder = (a: RoadmapNode, b: RoadmapNode) =>
  a.tier - b.tier || a.sort_order - b.sort_order

const groups = computed(() => {
  const tiers = [...new Set(props.nodes.map((node) => node.tier))].sort((a, b) => a - b)
  return tiers.map((tier) => {
    const nodes = props.nodes.filter((node) => node.tier === tier).sort(inLearningOrder)

    return {
      key: `tier-${tier}`,
      label: tierLabel(tier),
      nodes,
      pickedCount: nodes.filter((node) => picked.value.has(node.id)).length,
    }
  })
})

function toggle(id: number) {
  const next = new Set(picked.value)
  if (next.has(id)) next.delete(id)
  else next.add(id)

  emit('update:modelValue', [...next])
}

function toggleTier(nodes: RoadmapNode[], allPicked: boolean) {
  const next = new Set(picked.value)
  for (const node of nodes) {
    if (allPicked) next.delete(node.id)
    else next.add(node.id)
  }

  emit('update:modelValue', [...next])
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <fieldset v-for="group in groups" :key="group.key" class="flex flex-col gap-3">
      <!-- A legend must be the fieldset's first child, so the visible row repeats it for sight only. -->
      <legend class="sr-only">
        {{ group.label }}, {{ group.pickedCount }} de {{ group.nodes.length }} marcados
      </legend>
      <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-semibold text-on-surface" aria-hidden="true">
          {{ group.label }}
          <span class="tabular ml-1 font-mono text-xs font-normal text-on-surface-variant">
            {{ group.pickedCount }}/{{ group.nodes.length }}
          </span>
        </p>
        <BaseButton
          variant="ghost"
          size="sm"
          :aria-label="
            group.pickedCount === group.nodes.length
              ? `Quitar todos los patrones de ${group.label}`
              : `Marcar todos los patrones de ${group.label}`
          "
          @click="toggleTier(group.nodes, group.pickedCount === group.nodes.length)"
        >
          {{ group.pickedCount === group.nodes.length ? 'Quitar todos' : 'Marcar todos' }}
        </BaseButton>
      </div>

      <div class="grid grid-cols-2 gap-2 lg:grid-cols-3">
        <label
          v-for="node in group.nodes"
          :key="node.id"
          class="focus-ring-within flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-2 transition-[color,background-color,border-color] duration-150 ease-out sm:gap-3 sm:px-3"
          :class="
            picked.has(node.id)
              ? 'border-primary bg-primary/8 text-primary-accent'
              : 'border-hairline bg-canvas text-on-surface hover:border-hairline-hover'
          "
        >
          <input
            type="checkbox"
            class="sr-only"
            :checked="picked.has(node.id)"
            @change="toggle(node.id)"
          />
          <span
            class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm border"
            :class="
              picked.has(node.id)
                ? 'border-primary bg-primary text-on-primary'
                : 'border-hairline-hover'
            "
            aria-hidden="true"
          >
            <i v-if="picked.has(node.id)" class="bi bi-check-lg text-micro" />
          </span>
          <span class="min-w-0 text-ui leading-snug font-semibold [overflow-wrap:anywhere]">
            {{ node.name }}
          </span>
        </label>
      </div>
    </fieldset>
  </div>
</template>
