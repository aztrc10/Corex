<script setup lang="ts">
import type { RouteLocationRaw } from 'vue-router'

export interface BreadcrumbItem {
  label: string
  to?: RouteLocationRaw
  mono?: boolean
}

withDefaults(
  defineProps<{
    title: string
    subtitle?: string
    breadcrumbs?: BreadcrumbItem[]
  }>(),
  { subtitle: '', breadcrumbs: () => [] },
)
</script>

<template>
  <div class="flex flex-col gap-4">
    <nav v-if="breadcrumbs.length > 1" aria-label="Ruta de navegación">
      <ol class="flex flex-wrap items-center gap-2 text-[0.6875rem] text-on-surface-variant">
        <li
          v-for="(item, index) in breadcrumbs"
          :key="`${item.label}-${index}`"
          class="flex items-center gap-2"
        >
          <RouterLink
            v-if="item.to"
            :to="item.to"
            class="transition hover:text-on-surface"
            :class="item.mono ? 'font-mono' : ''"
          >
            {{ item.label }}
          </RouterLink>
          <span
            v-else
            :aria-current="index === breadcrumbs.length - 1 ? 'page' : undefined"
            :class="[
              item.mono ? 'font-mono' : '',
              index === breadcrumbs.length - 1 ? 'text-on-surface' : '',
            ]"
          >
            {{ item.label }}
          </span>
          <i
            v-if="index < breadcrumbs.length - 1"
            class="bi bi-chevron-right text-[0.5rem]"
            aria-hidden="true"
          />
        </li>
      </ol>
    </nav>

    <div class="flex flex-wrap items-end justify-between gap-5">
      <div class="min-w-0">
        <h1 class="text-xl font-bold tracking-tight">{{ title }}</h1>
        <p
          v-if="subtitle || $slots.subtitle"
          class="mt-1.5 flex flex-wrap items-center gap-2.5 text-[0.8125rem] text-on-surface-variant"
        >
          <slot name="subtitle">{{ subtitle }}</slot>
        </p>
      </div>
      <div v-if="$slots.actions" class="flex items-center gap-2.5">
        <slot name="actions" />
      </div>
    </div>
  </div>
</template>
