<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const isRegister = computed(() => route.name === 'register')

const tabs = [
  { name: 'login', label: 'Iniciar sesión' },
  { name: 'register', label: 'Crear cuenta' },
] as const
</script>

<template>
  <nav
    class="relative grid grid-cols-2 rounded-[10px] border border-hairline bg-field p-1"
    aria-label="Acceso a la cuenta"
  >
    <span
      class="absolute inset-y-1 w-[calc(50%-4px)] rounded-[6px] border border-hairline-hover bg-white shadow-sm transition-[left] duration-[220ms] ease-[cubic-bezier(.2,.8,.2,1)] motion-reduce:transition-none dark:bg-surface-3"
      :class="isRegister ? 'left-1/2' : 'left-1'"
      aria-hidden="true"
    />
    <!-- Tabs swap the screen in place: Back leaves the auth screens instead of undoing a tab. -->
    <RouterLink
      v-for="tab in tabs"
      :key="tab.name"
      :to="{ name: tab.name }"
      replace
      class="focus-ring relative flex h-[34px] items-center justify-center rounded-[6px] text-[13px] font-medium transition-colors duration-150"
      :class="
        route.name === tab.name
          ? 'text-on-surface dark:text-white'
          : 'text-on-surface-muted hover:text-on-surface'
      "
      >{{ tab.label }}</RouterLink
    >
  </nav>
</template>
