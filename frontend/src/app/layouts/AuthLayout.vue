<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import AuthBrandPanel, { type AuthPanel } from '@/features/auth/components/AuthBrandPanel.vue'
import AuthCrossfade from '@/features/auth/components/AuthCrossfade.vue'
import AuthModeNav from '@/features/auth/components/AuthModeNav.vue'
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue'

const route = useRoute()
const panel = computed(() => route.meta.authPanel as AuthPanel | undefined)
const isRegister = computed(() => panel.value === 'register')
const showTabs = computed(() => panel.value === 'login' || panel.value === 'register')

// Both halves cross at once; the layout stays mounted so the transforms can animate.
const swap =
  'transition-transform duration-700 ease-[cubic-bezier(.7,0,.2,1)] motion-reduce:transform-none motion-reduce:transition-none'
</script>

<template>
  <div
    class="relative min-h-dvh overflow-x-clip bg-canvas text-on-surface"
    :class="{ 'split:grid split:grid-cols-2': panel }"
  >
    <!-- Beside the panel the columns swap places, so a toggle inside the form column would land
         mid-screen on the register side. Out here it keeps the page's top-right corner, on the
         same line the column header puts it. -->
    <div v-if="panel" class="absolute top-6 right-10 z-20 hidden split:block">
      <ThemeToggle size="lg" />
    </div>
    <AuthBrandPanel
      v-if="panel"
      :mode="panel"
      class="z-10"
      :class="[swap, { 'split:translate-x-full': isRegister }]"
    />

    <div
      class="relative z-0 flex min-h-dvh flex-col px-5 pt-4 pb-5 split:px-10 split:py-6"
      :class="[swap, { 'split:-translate-x-full': isRegister }]"
    >
      <header class="flex items-center justify-between gap-2">
        <RouterLink
          :to="{ name: 'landing' }"
          aria-label="Corex, volver a la página principal"
          class="focus-ring flex items-center gap-2.5 rounded-md text-[15px] font-semibold text-on-surface"
          :class="{ 'split:invisible': panel }"
        >
          <img src="/media/logo.png" alt="" class="size-8 rounded-lg" />
          Corex
        </RouterLink>
        <ThemeToggle size="lg" :class="{ 'split:hidden': panel }" />
      </header>

      <!-- Login and register start on one fixed line (see --spacing-auth-anchor), so the swap
           between them only slides sideways. Recovery stays top-aligned: its panel lines its steps
           up with the top of the form. -->
      <main
        id="main-content"
        class="mx-auto flex w-full max-w-[400px] flex-1 flex-col pb-8"
        :class="
          showTabs
            ? 'pt-8 split:pt-auth-anchor'
            : panel
              ? 'pt-8 split:pt-auth-top'
              : 'pt-[max(64px,18vh)]'
        "
      >
        <AuthCrossfade>
          <AuthModeNav v-if="showTabs" key="tabs" class="mb-7" />
        </AuthCrossfade>
        <RouterView v-slot="{ Component, route: view }">
          <AuthCrossfade>
            <component :is="Component" :key="view.name" />
          </AuthCrossfade>
        </RouterView>
      </main>

      <footer class="flex items-center justify-between text-[11px] text-on-surface-muted">
        <span :class="{ 'split:invisible': panel }">© 2026 Corex</span>
        <nav class="flex gap-4" aria-label="Legal">
          <RouterLink
            :to="{ name: 'privacy' }"
            class="focus-ring -my-3 inline-flex min-h-11 items-center rounded-md transition-colors duration-150 hover:text-on-surface"
            >Privacidad</RouterLink
          >
          <RouterLink
            :to="{ name: 'terms' }"
            class="focus-ring -my-3 inline-flex min-h-11 items-center rounded-md transition-colors duration-150 hover:text-on-surface"
            >Términos</RouterLink
          >
        </nav>
      </footer>
    </div>
  </div>
</template>
