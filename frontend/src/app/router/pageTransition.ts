let leaving: Promise<void> | null = null
let finish: (() => void) | null = null

/**
 * The app's page transition is `out-in`: while the old page fades out it still holds the scroll
 * height, so the router must wait for it before scrolling the new one. `AppLayout` reports the
 * leave; zones without a transition never start one, and the router does not wait at all.
 */
export const pageTransition = {
  leave() {
    leaving = new Promise((resolve) => (finish = resolve))
  },
  left() {
    finish?.()
    leaving = finish = null
  },
  /** Resolves once the outgoing page is gone, or right away when none is leaving. */
  settled(): Promise<void> {
    return leaving ?? Promise.resolve()
  },
}
