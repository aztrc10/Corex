import { defineStore } from 'pinia'

import { onboardingSessionStorage } from '@/shared/services/storage'
import { useAuthStore } from '@/features/auth/stores/authStore'
import * as onboardingService from '@/features/onboarding/services/onboardingService'
import {
  tourSteps,
  type TourContext,
  type TourDemo,
  type TourStep,
} from '@/features/onboarding/steps'

/**
 * The welcome tour. The step is the single source of truth: the route it lives on is derived from
 * it, never stored beside it, so the two cannot disagree after a reload or a back button.
 */
export const useOnboardingStore = defineStore('onboarding', {
  state: () => ({
    active: false,
    /** Off a tour route (a typed URL): the overlay hides and the step is kept until the user returns. */
    paused: false,
    stepIndex: 0,
    /** Learned from the catalogue during the tour, for the detail and progress steps. */
    patternSlug: null as string | null,
    /**
     * Set the moment the tour ends, by any route. Without it, the next mount of the layout would
     * start the tour again in the same session, before the API answer has landed.
     */
    dismissed: false,
  }),
  getters: {
    /** The base tour plus what the user's goal adds to explain itself. */
    steps: (): TourStep[] => tourSteps(useAuthStore().user?.practice ?? null),
    total(): number {
      return this.steps.length
    },
    step(): TourStep | null {
      return this.active ? (this.steps[this.stepIndex] ?? null) : null
    },
    isFirst(): boolean {
      return this.stepIndex === 0
    },
    isLast(): boolean {
      return this.stepIndex >= this.steps.length - 1
    },
    context(): TourContext {
      return { patternSlug: this.patternSlug }
    },
    /**
     * The example the view on screen should render. It follows the step, so it switches on before
     * the tour navigates — a page mounts with its demo already there, never as an empty state first.
     */
    demo(): TourDemo | null {
      return this.active && !this.paused ? (this.step?.demo ?? null) : null
    },
  },
  actions: {
    /**
     * Runs only for a user whose account has never seen it, and resumes a tour this tab already
     * had open. A step id the list no longer has starts over rather than landing somewhere else.
     */
    start() {
      if (this.active || this.dismissed) return

      const user = useAuthStore().user
      if (user?.role !== 'user' || user.has_completed_onboarding !== false) return

      const saved = onboardingSessionStorage.get()
      const index = saved ? this.steps.findIndex((step) => step.id === saved.stepId) : -1

      this.stepIndex = Math.max(0, index)
      this.patternSlug = index >= 0 ? (saved?.patternSlug ?? null) : null
      this.paused = false
      this.active = true
      this.persist()
    },

    goTo(index: number) {
      if (!this.active) return

      this.stepIndex = Math.min(Math.max(0, index), this.steps.length - 1)
      this.paused = false
      this.persist()
    },

    next() {
      if (this.isLast) {
        this.end()

        return
      }

      this.goTo(this.stepIndex + 1)
    },

    prev() {
      if (!this.isFirst) this.goTo(this.stepIndex - 1)
    },

    pause() {
      if (this.active) this.paused = true
    },

    resume() {
      this.paused = false
    },

    /** The first catalogue row, handed over by the patterns page; the first one offered wins. */
    providePattern(slug: string | null | undefined) {
      if (!this.active || this.patternSlug || !slug) return

      this.patternSlug = slug
      this.persist()
    },

    /**
     * Closes the tour and records it. The local flag flips **first**: that is what stops the tour
     * re-opening on the next mount, whatever the request does.
     *
     * Trade-off: if the request fails nothing was recorded, so the tour returns on the next login.
     * A local-storage guard would instead claim a completion the backend never saw.
     */
    end() {
      this.active = false
      this.paused = false
      this.dismissed = true
      onboardingSessionStorage.clear()

      const auth = useAuthStore()
      if (auth.user) auth.user.has_completed_onboarding = true

      // Fire and forget, through a promise chain so that neither a rejection nor a synchronous
      // throw can travel back out: closing the tour must never depend on the request.
      Promise.resolve()
        .then(() => onboardingService.complete())
        .catch(() => {})
    },

    persist() {
      const step = this.steps[this.stepIndex]
      if (this.active && step) {
        onboardingSessionStorage.set({ stepId: step.id, patternSlug: this.patternSlug })
      }
    },
  },
})
