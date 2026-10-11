import { useRouter } from 'vue-router'

import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore'
import type { TourStep } from '@/features/onboarding/steps'
import { decideNavigation } from '@/features/onboarding/utils/navigation'

export type RouteOutcome = 'ready' | 'unresolvable' | 'failed'

/**
 * The tour's hold on the router: it moves the user to each step's route, and it reads every
 * navigation it did not start — a back button, the interactive step's own button — to keep the
 * step in step with the page on screen.
 */
export function useTourNavigation() {
  const router = useRouter()
  const store = useOnboardingStore()

  /** True for the duration of the tour's own push, so the hook below ignores it. */
  let navigating = false
  let removeHook: (() => void) | null = null

  /** Puts the user on `step`'s route. `unresolvable` means its params are not known yet. */
  async function ensureRoute(step: TourStep): Promise<RouteOutcome> {
    const params = step.params ? step.params(store.context) : {}
    if (params === null) return 'unresolvable'

    const current = router.currentRoute.value
    const onRoute =
      current.name === step.routeName &&
      Object.entries(params).every(([key, value]) => current.params[key] === value)
    if (onRoute) return 'ready'

    navigating = true
    try {
      // Resolves once the lazy route component has loaded and the navigation is confirmed.
      const failure = await router.push({ name: step.routeName, params })

      return failure ? 'failed' : 'ready'
    } catch {
      return 'failed'
    } finally {
      navigating = false
    }
  }

  /**
   * `afterEach`, not `beforeEach`: by the time the step changes, the route has too, so the step's
   * own resolution finds the user already where it needs them and does not push again.
   */
  function attach() {
    detach()
    removeHook = router.afterEach((to, _from, failure) => {
      if (navigating || failure || !store.active) return

      const decision = decideNavigation(store.steps, store.stepIndex, String(to.name ?? ''))
      if (decision.kind === 'stay') store.resume()
      else if (decision.kind === 'goto') store.goTo(decision.index)
      else store.pause()
    })
  }

  function detach() {
    removeHook?.()
    removeHook = null
  }

  /**
   * Moves the tour on. On the last step it closes the tour, and takes the user to the page that step
   * names, if any; skipping the tour leaves them where they are.
   */
  function next() {
    const finishRoute = store.isLast ? store.step?.finishRoute : undefined

    store.next()
    // The router keeps the scroll on purpose; a tour that ends on another page starts it at the top.
    if (finishRoute) void router.push({ name: finishRoute }).then(() => window.scrollTo({ top: 0 }))
  }

  return { ensureRoute, attach, detach, next }
}
