<script setup lang="ts">
import { useRoute } from 'vue-router'

defineProps<{ pattern: string }>()

const route = useRoute()

const TABS = [
  { name: 'patterns.show', label: 'Detalle' },
  { name: 'patterns.progress', label: 'Progreso' },
] as const
</script>

<template>
  <nav
    aria-label="Secciones del patrón"
    class="inline-flex h-8.5 overflow-hidden rounded-[0.4375rem] border border-hairline bg-surface"
  >
    <RouterLink
      v-for="(tab, index) in TABS"
      :key="tab.name"
      :to="{ name: tab.name, params: { pattern } }"
      :aria-current="route.name === tab.name ? 'page' : undefined"
      class="inline-flex items-center px-3.75 text-[0.8125rem] transition"
      :class="[
        index > 0 ? 'border-l border-hairline' : '',
        route.name === tab.name
          ? 'bg-surface-3 font-semibold text-primary-accent'
          : 'text-on-surface-variant hover:text-on-surface',
      ]"
    >
      {{ tab.label }}
    </RouterLink>
  </nav>
</template>
