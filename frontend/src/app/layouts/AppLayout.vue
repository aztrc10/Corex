<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue'
import { useAuthStore } from '@/features/auth/stores/authStore'

const route = useRoute()
const auth = useAuthStore()

const isAdmin = computed(() => auth.user?.role === 'admin')

const adminLinks = [
  { name: 'dashboard', label: 'Resumen' },
  { name: 'admin.patterns', label: 'Patrones' },
  { name: 'admin.problems', label: 'Problemas' },
]

// Nested views belong to the section of their parent resource.
const NESTED_SECTION: Record<string, string> = {
  'admin.pattern.problems': 'admin.problems',
  'admin.pattern.prerequisites': 'admin.patterns',
}
const activeNav = computed(() => NESTED_SECTION[String(route.name)] ?? route.name)

const ACTIVE = 'border-primary font-semibold text-primary'
const IDLE = 'border-transparent text-on-surface-variant hover:text-on-surface'
</script>

<template>
  <div class="min-h-screen bg-canvas text-on-surface">
    <header class="border-b border-hairline bg-surface">
      <div
        class="mx-auto flex max-w-[62.5rem] flex-wrap items-center justify-between gap-4 px-6 py-2.5"
      >
        <div class="flex items-center gap-6">
          <RouterLink
            :to="{ name: 'dashboard' }"
            class="flex items-center gap-2.5 text-[1.0625rem] font-bold tracking-tight"
          >
            <img src="/media/logo.png" alt="Corex" class="h-8.5 w-8.5 rounded-md" />
            Corex
          </RouterLink>

          <nav
            v-if="isAdmin"
            aria-label="Administración"
            class="flex items-center gap-5 text-[0.8125rem]"
          >
            <RouterLink
              v-for="link in adminLinks"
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
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-[62.5rem] px-6 py-8">
      <RouterView />
    </main>
  </div>
</template>
