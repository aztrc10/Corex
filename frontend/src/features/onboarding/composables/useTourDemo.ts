import { computed, type ComputedRef } from 'vue'

import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore'
import type { TourDemo } from '@/features/onboarding/steps'

/**
 * Whether the calling view should render its example: true only while the tour stands on it.
 *
 * Views swap their data source on this and never write the example into a store, so there is
 * nothing to clean up — the moment the step changes, the real (empty) data is back.
 */
export function useTourDemo(kind: TourDemo): ComputedRef<boolean> {
  const store = useOnboardingStore()

  return computed(() => store.demo === kind)
}
