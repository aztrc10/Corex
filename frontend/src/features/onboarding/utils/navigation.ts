import type { TourStep } from '@/features/onboarding/steps'

/** What the tour does about a navigation it did not start itself. */
export type NavigationDecision =
  /** The step's own route: nothing to do, or resume if the tour was paused. */
  | { kind: 'stay' }
  /** A neighbouring route of the tour: follow it to that step. */
  | { kind: 'goto'; index: number }
  /** Anywhere else: hide the tour and keep the step until the user comes back. */
  | { kind: 'pause' }

/** First and last index of the run of consecutive steps that share `index`'s route. */
function segmentOf(steps: TourStep[], index: number): { start: number; end: number } {
  const route = steps[index]?.routeName
  let start = index
  let end = index
  while (start > 0 && steps[start - 1]?.routeName === route) start -= 1
  while (end < steps.length - 1 && steps[end + 1]?.routeName === route) end += 1

  return { start, end }
}

/**
 * Maps a user-initiated navigation to a tour move.
 *
 * Only the **adjacent** routes are followed. Going back lands on the last step of the previous
 * route, which is what the browser's back button means after the tour moved forward. Going
 * forward is followed only from the last step of the current route — the one place the tour itself
 * would move on from — which is also how the interactive step advances: "Registrar intento"
 * navigates to the next route, and the tour follows. A step that is not last on its route, or a
 * far-away URL, never skips steps; it pauses.
 */
export function decideNavigation(
  steps: TourStep[],
  index: number,
  destination: string,
): NavigationDecision {
  const current = steps[index]
  if (!current) return { kind: 'pause' }
  if (destination === current.routeName) return { kind: 'stay' }

  const { start, end } = segmentOf(steps, index)

  const previous = steps[start - 1]
  if (previous && previous.routeName === destination) return { kind: 'goto', index: start - 1 }

  const following = steps[end + 1]
  if (index === end && following && following.routeName === destination) {
    return { kind: 'goto', index: end + 1 }
  }

  return { kind: 'pause' }
}
