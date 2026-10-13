<script setup lang="ts">
import { computed } from 'vue'

import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'
import BaseSearchField from '@/shared/components/data/BaseSearchField.vue'
import type { ActiveFilter } from '@/shared/components/data/types'
import BaseSelect from '@/shared/components/ui/BaseSelect.vue'
import type { SelectOption } from '@/shared/components/ui/types'
import { tierLabel } from '@/shared/utils/tier'
import type { PatternFilters, PatternReviewFilter } from '@/features/patterns/types/patterns'
import type { PatternTier } from 'types/memory'

const props = defineProps<{ filters: PatternFilters }>()

const emit = defineEmits<{ update: [partial: Partial<PatternFilters>]; clear: [] }>()

const TIERS: PatternTier[] = [1, 2, 3, 4, 5]

const TIER_OPTIONS: SelectOption[] = TIERS.map((tier) => ({
  value: tier,
  label: tierLabel(tier),
}))

const REVIEW_OPTIONS: SelectOption[] = [
  { value: 'overdue', label: 'Vencidos' },
  { value: 'week', label: 'Próximos 7 días' },
  { value: 'unpracticed', label: 'Sin practicar' },
]

const ORDER_OPTIONS: SelectOption[] = [
  { value: 'catalog', label: 'Catálogo' },
  { value: 'next_review', label: 'Próximo repaso primero' },
]

type FilterKey = 'pattern_name' | 'tier' | 'review'

const CLEARED: Record<FilterKey, Partial<PatternFilters>> = {
  pattern_name: { pattern_name: '' },
  tier: { tier: '' },
  review: { review: '' },
}

const active = computed(() => {
  const { pattern_name, tier, review } = props.filters
  const list: ActiveFilter<FilterKey>[] = []
  if (pattern_name) list.push({ key: 'pattern_name', label: `“${pattern_name}”` })
  if (tier) list.push({ key: 'tier', label: tierLabel(tier) })
  if (review) {
    const label = REVIEW_OPTIONS.find((option) => option.value === review)?.label ?? review
    list.push({ key: 'review', label })
  }

  return list
})

function setTier(value: string) {
  const tier = TIERS.find((candidate) => candidate === Number(value))
  emit('update', { tier: tier ?? '' })
}

function setReview(value: string) {
  emit('update', { review: value as PatternReviewFilter | '' })
}

function setOrder(value: string) {
  emit('update', { order: value === 'next_review' ? 'next_review' : 'catalog' })
}
</script>

<template>
  <BaseFilterBar
    id="pattern-filters"
    collapsible
    :active="active"
    @remove="emit('update', CLEARED[$event])"
    @clear="emit('clear')"
  >
    <div class="w-full sm:w-56">
      <BaseSearchField
        id="patterns-search"
        label="Buscar"
        placeholder="Buscar patrón"
        :model-value="filters.pattern_name"
        @update:model-value="emit('update', { pattern_name: $event })"
      />
    </div>
    <div class="w-full sm:w-36">
      <BaseSelect
        id="patterns-tier"
        label="Tier"
        placeholder="Todos"
        :options="TIER_OPTIONS"
        :model-value="filters.tier"
        @update:model-value="setTier"
      />
    </div>
    <div class="w-full sm:w-44">
      <BaseSelect
        id="patterns-review"
        label="Repaso"
        placeholder="Todos"
        :options="REVIEW_OPTIONS"
        :model-value="filters.review"
        @update:model-value="setReview"
      />
    </div>
    <div class="w-full sm:w-52">
      <BaseSelect
        id="patterns-order"
        label="Orden"
        :options="ORDER_OPTIONS"
        :model-value="filters.order"
        @update:model-value="setOrder"
      />
    </div>
  </BaseFilterBar>
</template>
