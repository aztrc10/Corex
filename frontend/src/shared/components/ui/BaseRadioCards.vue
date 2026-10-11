<script setup lang="ts">
import { uid } from '@/shared/utils/uid'
import type { RadioCardOption } from '@/shared/components/ui/types'

withDefaults(
  defineProps<{
    modelValue?: string | number | null
    options: RadioCardOption[]
    /** Accessible name of the group. */
    label: string
    /** `inline`: check mark, label and meta in a row. `stacked`: icon over label and description. */
    layout?: 'inline' | 'stacked'
    columns?: 2 | 3 | 4
    /**
     * Columns follow the width of the group rather than the viewport: a group inside a narrow
     * modal stacks its cards even on a wide screen.
     */
    fitContainer?: boolean
    error?: string
  }>(),
  { modelValue: null, layout: 'inline', columns: 2, fitContainer: false, error: '' },
)

const emit = defineEmits<{ 'update:modelValue': [value: string | number] }>()

// Native radios sharing a name give arrow-key navigation and screen reader semantics for free.
const name = uid('radio-cards')
</script>

<template>
  <fieldset
    class="flex flex-col gap-2"
    :class="{ '@container': fitContainer }"
    :aria-invalid="error ? 'true' : undefined"
  >
    <legend class="sr-only">{{ label }}</legend>
    <div
      class="grid gap-3"
      :class="
        fitContainer
          ? columns === 4
            ? 'grid-cols-2 @xl:grid-cols-4'
            : columns === 3
              ? 'grid-cols-1 @xl:grid-cols-3'
              : 'grid-cols-1 @lg:grid-cols-2'
          : columns === 4
            ? 'grid-cols-2 sm:grid-cols-4'
            : columns === 3
              ? 'grid-cols-1 sm:grid-cols-3'
              : 'grid-cols-1 sm:grid-cols-2'
      "
    >
      <label
        v-for="option in options"
        :key="option.value"
        class="focus-ring-within relative flex cursor-pointer rounded-lg border transition"
        :class="[
          layout === 'stacked'
            ? 'flex-col items-center justify-center gap-1 px-2 py-3 text-center'
            : [
                'gap-3 px-3 py-3',
                option.description ? 'items-start' : 'items-center',
                // Side by side the tile, the text and the mark get cramped: from `sm` the text wraps
                // under the tile instead, with the whole width of the card.
                option.icon ? 'flex-wrap content-start' : '',
              ],
          modelValue === option.value
            ? 'border-primary bg-primary/8 text-primary-accent'
            : error
              ? 'border-danger bg-canvas text-on-surface-variant'
              : 'border-hairline bg-canvas text-on-surface-variant hover:border-hairline-hover',
        ]"
      >
        <input
          type="radio"
          class="sr-only"
          :name="name"
          :value="option.value"
          :checked="modelValue === option.value"
          @change="emit('update:modelValue', option.value)"
        />
        <i
          v-if="option.icon && layout === 'stacked'"
          :class="['bi', option.icon, 'text-sm']"
          aria-hidden="true"
        />
        <!-- Inline, an icon gets its own tile and the check mark still says which one is picked. -->
        <span
          v-else-if="option.icon"
          class="inline-flex size-9 shrink-0 items-center justify-center rounded-md border transition-[color,background-color,border-color] duration-150 ease-out"
          :class="
            modelValue === option.value
              ? 'border-primary/30 bg-primary/10 text-primary-accent'
              : 'border-hairline bg-on-surface/5 text-on-surface-variant'
          "
          aria-hidden="true"
        >
          <i :class="['bi', option.icon, 'text-base']" />
        </span>
        <span
          v-if="!option.icon || layout === 'inline'"
          class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full border"
          :class="[
            modelValue === option.value
              ? 'border-primary bg-primary text-on-primary'
              : 'border-hairline-hover',
            // Beside an icon tile the mark moves to the trailing corner, out of the reading line.
            option.icon ? 'order-last ml-auto sm:order-none' : '',
            // Optically on the first line of the label when a description follows it.
            layout === 'inline' && option.description ? 'mt-0.5' : '',
          ]"
          aria-hidden="true"
        >
          <i v-if="modelValue === option.value" class="bi bi-check-lg text-micro" />
        </span>
        <!-- Inline, the description sits under its label; stacked, both are centered lines. -->
        <span
          class="flex min-w-0 flex-col gap-1"
          :class="
            layout === 'stacked'
              ? 'items-center'
              : option.icon
                ? 'flex-1 sm:order-last sm:basis-full'
                : ''
          "
        >
          <span
            class="text-ui font-semibold"
            :class="layout === 'inline' && modelValue !== option.value ? 'text-on-surface' : ''"
          >
            {{ option.label }}
          </span>
          <span v-if="option.description" class="text-xs leading-snug text-pretty">
            {{ option.description }}
          </span>
        </span>
        <span
          v-if="option.meta"
          class="tabular ml-auto shrink-0 font-mono text-xs whitespace-nowrap text-on-surface-variant"
        >
          {{ option.meta }}
        </span>
      </label>
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
  </fieldset>
</template>
