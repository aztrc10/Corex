<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue'
import AppBottomNav from '@/app/layouts/AppBottomNav.vue'
import LogoutButton from '@/features/auth/components/LogoutButton.vue'
import { useAuthStore } from '@/features/auth/stores/authStore'
import { homeRouteFor } from '@/app/router/guards'

const route = useRoute()
const auth = useAuthStore()

const isAdmin = computed(() => auth.user?.role === 'admin')

const adminLinks = [
  { name: 'admin.dashboard', label: 'Resumen', icon: 'bi-speedometer2' },
  { name: 'admin.patterns', label: 'Patrones', icon: 'bi-diagram-3' },
  { name: 'admin.problems', label: 'Problemas', icon: 'bi-code-square' },
]

// Only the user screens that exist; Patrones and Problemas arrive with their own screens.
// Nav labels stay short even on desktop (the page's own <h1> carries the full name) — five
// cells need it below md, and "Agenda" is reserved: it is one of the Mes/Agenda view modes
// inside the Calendario page itself, so the nav says "Repasos" instead.
const userLinks = [
  { name: 'dashboard', label: 'Resumen', icon: 'bi-speedometer2' },
  { name: 'patterns', label: 'Patrones', icon: 'bi-diagram-3' },
  { name: 'schedule', label: 'Repasos', icon: 'bi-calendar3' },
  { name: 'reports', label: 'Reports', icon: 'bi-journal-text' },
  { name: 'roadmap', label: 'Roadmap', icon: 'bi-diagram-2' },
]

const navLinks = computed(() => (isAdmin.value ? adminLinks : userLinks))
const homeRoute = computed(() => homeRouteFor(auth.user?.role ?? null))

// Nested views belong to the section of their parent resource.
const NESTED_SECTION: Record<string, string> = {
  'admin.pattern.problems': 'admin.problems',
  'admin.pattern.prerequisites': 'admin.patterns',
  'patterns.show': 'patterns',
  'patterns.progress': 'patterns',
  // Entered from the dashboard, so the Resumen tab stays lit inside the guided review.
  review: 'dashboard',
  'reports.create': 'reports',
  'reports.show': 'reports',
}
const activeNav = computed(() => NESTED_SECTION[String(route.name)] ?? route.name)

const ACTIVE = 'border-primary font-semibold text-primary'
const IDLE = 'border-transparent text-on-surface-variant hover:text-on-surface'
</script>

<template>
  <div class="min-h-dvh bg-canvas text-on-surface">
    <header class="border-b border-hairline bg-surface">
      <div
        class="mx-auto flex max-w-[62.5rem] flex-wrap items-center justify-between gap-4 px-4 py-2.5 sm:px-6"
      >
        <div class="flex min-w-0 items-center gap-6">
          <RouterLink
            :to="homeRoute"
            class="flex shrink-0 items-center gap-2.5 text-[1.0625rem] font-bold tracking-tight"
          >
            <img src="/media/logo.png" alt="Corex" class="h-8.5 w-8.5 rounded-md" />
            Corex
          </RouterLink>

          <!-- Below md the same links live in AppBottomNav. -->
          <nav
            :aria-label="isAdmin ? 'Administración' : 'Navegación principal'"
            class="hidden items-center gap-5 text-[0.8125rem] md:flex"
          >
            <RouterLink
              v-for="link in navLinks"
              :key="link.name"
              :to="{ name: link.name }"
              class="border-b-2 py-1.5 transition"
              :class="activeNav === link.name ? ACTIVE : IDLE"
            >
              {{ link.label }}
            </RouterLink>
          </nav>
        </div>

        <div class="flex items-center gap-2.5">
          <BaseBadge v-if="isAdmin" shape="pill" icon="bi-shield-lock">Admin</BaseBadge>
          <ThemeToggle />
          <LogoutButton />
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-[62.5rem] px-4 py-8 pb-24 sm:px-6 md:pb-8">
      <RouterView />
    </main>

    <AppBottomNav :links="navLinks" :active="String(activeNav)" />
  </div>
</template>
