<script setup lang="ts">
import { ref } from 'vue'

import BaseFilterBar from '@/shared/components/data/BaseFilterBar.vue'
import BaseSearchField from '@/shared/components/data/BaseSearchField.vue'
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseSelect from '@/shared/components/ui/BaseSelect.vue'
import type { SelectOption } from '@/shared/components/ui/types'
import type { PatternFilters, PatternReviewFilter } from '@/features/patterns/types/patterns'

defineProps<{ filters: PatternFilters; hasFilters: boolean }>()

const emit = defineEmits<{ update: [partial: Partial<PatternFilters>]; clear: [] }>()

/** Folded on narrow screens until the user asks for it. */
const open = ref(false)

const TIER_OPTIONS: SelectOption[] = [1, 2, 3].map((tier) => ({
  value: tier,
  label: `Tier ${tier}`,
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

function setTier(value: string) {
  const tier = Number(value)
  emit('update', { tier: tier === 1 || tier === 2 || tier === 3 ? tier : '' })
}

function setReview(value: string) {
  emit('update', { review: value as PatternReviewFilter | '' })
}

function setOrder(value: string) {
  emit('update', { order: value === 'next_review' ? 'next_review' : 'catalog' })
}
</script>

<template>
  <div class="flex flex-col gap-2">
    <BaseButton
      class="self-start md:hidden"
      variant="ghost"
      size="sm"
      icon="bi-funnel"
      icon-position="leading"
      :aria-expanded="open"
      aria-controls="pattern-filters"
      @click="open = !open"
    >
      Filtros
    </BaseButton>

    <div id="pattern-filters" :class="open ? '' : 'max-md:hidden'">
      <BaseFilterBar>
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
        <template v-if="hasFilters" #meta>
          <button type="button" class="text-primary-accent hover:underline" @click="emit('clear')">
            Limpiar filtros
          </button>
        </template>
      </BaseFilterBar>
    </div>
  </div>
</template>
