<script setup lang="ts">
import { computed, watch } from 'vue';
import { useRoute } from 'vue-router';

import BaseBadge from '@/shared/components/ui/BaseBadge.vue';
import AlertMessage from '@/shared/components/feedback/AlertMessage.vue';
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue';
import AppBottomNav from '@/app/layouts/AppBottomNav.vue';
import OnboardingTour from '@/features/onboarding/components/OnboardingTour.vue';
import AccountMenu from '@/features/auth/components/AccountMenu.vue';
import { useAuthStore } from '@/features/auth/stores/authStore';
import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore';
import { homeRouteFor } from '@/app/router/guards';
import { pageTransition } from '@/app/router/pageTransition';

const route = useRoute();
const auth = useAuthStore();
const onboarding = useOnboardingStore();

const isAdmin = computed(() => auth.user?.role === 'admin');

// Started on any /app route, not only the summary: a reload in the middle of the tour lands on
// whichever page its step was on, and resumes there. The store decides whether this account has
// ever seen it; `auth.user` is watched because it is set before mount, and again after login.
watch(
  () => auth.user,
  () => onboarding.start(),
  { immediate: true },
);

const adminLinks = [
  { name: 'admin.dashboard', label: 'Resumen', icon: 'bi-speedometer2' },
  { name: 'admin.patterns', label: 'Patrones', icon: 'bi-diagram-3' },
  { name: 'admin.problems', label: 'Problemas', icon: 'bi-code-square' },
  { name: 'admin.candidates', label: 'Candidatos', icon: 'bi-inboxes' },
];

// Nav labels stay short even on desktop (the page's own <h1> carries the full name) — six
// cells need it below md. Each label matches its page's title, so a screen has one name.
const userLinks = [
  { name: 'dashboard', label: 'Resumen', icon: 'bi-speedometer2' },
  { name: 'patterns', label: 'Patrones', icon: 'bi-diagram-3' },
  { name: 'problems', label: 'Problemas', icon: 'bi-code-square' },
  { name: 'schedule', label: 'Calendario', icon: 'bi-calendar3' },
  { name: 'reports', label: 'Intentos', icon: 'bi-journal-text' },
  { name: 'roadmap', label: 'Roadmap', icon: 'bi-diagram-2' },
];

const navLinks = computed(() => (isAdmin.value ? adminLinks : userLinks));

// A new screen announces itself: focus lands on its title, as a page load would. The tour keeps
// focus on its own card while it runs.
function focusHeading(page: Element) {
  if (onboarding.active && !onboarding.paused) return;
  page.querySelector<HTMLElement>('h1')?.focus({ preventScroll: true });
}
const homeRoute = computed(() => homeRouteFor(auth.user?.role ?? null));

watch(
  () => route.name,
  (name) => {
    if (name !== 'dashboard' && name !== 'admin.dashboard') auth.clearAccessNotice();
  },
);

// Nested views belong to the section of their parent resource.
const NESTED_SECTION: Record<string, string> = {
  'admin.pattern.problems': 'admin.problems',
  'admin.pattern.prerequisites': 'admin.patterns',
  'patterns.show': 'patterns',
  'patterns.progress': 'patterns',
  'problems.show': 'problems',
  // Entered from the dashboard, so the Resumen tab stays lit inside the guided review.
  review: 'dashboard',
  'reports.create': 'reports',
  'reports.show': 'reports',
};
const activeNav = computed(() => NESTED_SECTION[String(route.name)] ?? route.name);

const ACTIVE = 'border-primary font-semibold text-primary';
const IDLE = 'border-transparent text-on-surface-variant hover:text-on-surface';
</script>

<template>
  <div class="relative isolate min-h-dvh overflow-x-clip bg-canvas text-on-surface">
    <!-- isolate on the root keeps this -z-10 layer inside it: over the canvas, under the content.
         It scrolls with the page rather than staying fixed, so a phone's overscroll bounce never
         pulls it into view above the header. -->
    <div
      class="app-atmosphere pointer-events-none absolute inset-x-0 top-0 -z-10 h-[40rem]"
      aria-hidden="true"
    />
    <!-- Stays on top while scrolling and reaches up behind the status bar; translucent, so the
         page slides under it instead of being cut off at a hard edge. -->
    <header
      class="sticky top-0 z-30 border-b border-hairline bg-surface/80 pt-[env(safe-area-inset-top)] backdrop-blur-md"
    >
      <div
        class="mx-auto flex max-w-[62.5rem] flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6"
      >
        <div class="flex min-w-0 items-center gap-6">
          <RouterLink
            :to="homeRoute"
            class="flex min-h-11 shrink-0 items-center gap-3 text-base font-bold tracking-tight sm:min-h-0"
          >
            <img src="/media/logo.png" alt="Corex" class="h-8 w-8 rounded-md" />
            Corex
          </RouterLink>

          <!-- Below md the same links live in AppBottomNav. -->
          <nav
            :aria-label="isAdmin ? 'Administración' : 'Navegación principal'"
            class="hidden items-center gap-5 text-ui md:flex"
          >
            <RouterLink
              v-for="link in navLinks"
              :key="link.name"
              :to="{ name: link.name }"
              class="border-b-2 py-2 transition"
              :class="activeNav === link.name ? ACTIVE : IDLE"
            >
              {{ link.label }}
            </RouterLink>
          </nav>
        </div>

        <div class="flex items-center gap-3">
          <BaseBadge v-if="isAdmin" shape="pill" icon="bi-shield-lock">Admin</BaseBadge>
          <ThemeToggle />
          <AccountMenu />
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-[62.5rem] px-4 py-8 pb-24 sm:px-6 md:pb-8">
      <AlertMessage
        v-if="auth.accessNotice && (route.name === 'dashboard' || route.name === 'admin.dashboard')"
        :message="auth.accessNotice"
        icon="bi-shield-exclamation"
        variant="info"
        dismissible
        class="mb-5"
        @dismiss="auth.clearAccessNotice()"
      />
      <RouterView v-slot="{ Component, route: viewRoute }">
        <Transition
          v-if="viewRoute.meta.role === 'user'"
          name="page"
          mode="out-in"
          @before-leave="pageTransition.leave()"
          @after-leave="pageTransition.left()"
          @leave-cancelled="pageTransition.left()"
          @after-enter="focusHeading"
        >
          <div v-if="Component" :key="viewRoute.path">
            <component :is="Component" />
          </div>
        </Transition>
        <component :is="Component" v-else />
      </RouterView>
    </main>

    <AppBottomNav
      v-if="isAdmin || !onboarding.active || onboarding.paused"
      :links="navLinks"
      :active="String(activeNav)"
    />

    <OnboardingTour v-if="!isAdmin" />
  </div>
</template>
