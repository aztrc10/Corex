import { readonly, ref } from 'vue'

import type { Hole } from '@/features/onboarding/utils/holePath'
import type { Viewport } from '@/features/onboarding/utils/placement'

/** Breathing room between the spotlit element and the edge of the hole, on the 4px grid. */
export const PAD = 8
/**
 * A target with no surface of its own (a page title, bare text) has no edge to keep clear of, so a
 * hole drawn 8px out hugs its letters; it gets twice the room.
 */
export const TEXT_PAD = 16

export function paddingFor(style: Pick<CSSStyleDeclaration, 'backgroundColor' | 'borderTopWidth' | 'boxShadow'>): number {
  const transparent = style.backgroundColor === 'rgba(0, 0, 0, 0)' || style.backgroundColor === 'transparent'
  const borderless = parseFloat(style.borderTopWidth) === 0 && style.boxShadow === 'none'

  return transparent && borderless ? TEXT_PAD : PAD
}
/**
 * Where a target lands when it has to be scrolled to. Centred, unless it takes over half the
 * screen: then its middle is whatever happens to sit there — rows of a long list — so it shows
 * from its top, just below the header, where its title is.
 */
export function scrollBlockFor(height: number, viewportHeight: number): ScrollLogicalPosition {
  return height > viewportHeight / 2 ? 'start' : 'center'
}

/** How long a step waits for its target to render — a lazy route plus a data fetch. */
const RESOLVE_TIMEOUT_MS = 5000
/** Frames a rect must hold still to count as settled, and the most frames spent waiting for it. */
const STABLE_FRAMES = 3
const MAX_SETTLE_FRAMES = 45

/**
 * The same `data-tour` value can sit on two elements — a table above `md` and a card list below
 * it — so the lookup takes whichever is actually rendered.
 */
export function findTarget(name: string): HTMLElement | null {
  const matches = [...document.querySelectorAll<HTMLElement>(`[data-tour="${name}"]`)]

  return matches.find((el) => el.getClientRects().length > 0) ?? null
}

/**
 * Viewport size in the coordinate space `getBoundingClientRect` reports in: the layout viewport
 * without scrollbars. `innerWidth` includes the scrollbar, and a hole or card positioned against
 * it would sit under the bar or push the page sideways.
 */
function readViewport(): Viewport {
  const root = document.documentElement

  return { width: root.clientWidth, height: root.clientHeight }
}

function clamp(value: number, min: number, max: number): number {
  return Math.min(max, Math.max(min, value))
}

function nextFrame(): Promise<void> {
  return new Promise((resolve) => requestAnimationFrame(() => resolve()))
}

function sameBox(a: DOMRect, b: DOMRect): boolean {
  return a.top === b.top && a.left === b.left && a.width === b.width && a.height === b.height
}

/**
 * Finds, settles and follows the element a tour step points at.
 *
 * The rect is only ever read once the element exists, has been scrolled into view and has held
 * still for a few frames — never while a route or its data is still arriving, which is what made
 * the spotlight land on stale coordinates.
 */
export function useSpotlight() {
  const hole = ref<Hole | null>(null)
  const viewport = ref<Viewport>({ width: 0, height: 0 })

  let target: HTMLElement | null = null
  let frame = 0
  let resizeObserver: ResizeObserver | undefined
  let removalObserver: MutationObserver | undefined
  let onLost: (() => void) | null = null

  function measure() {
    viewport.value = readViewport()
    if (!target) return

    const box = target.getBoundingClientRect()
    const style = getComputedStyle(target)
    const pad = paddingFor(style)
    const { width, height } = viewport.value
    const x = clamp(box.left - pad, 0, width)
    const y = clamp(box.top - pad, 0, height)
    const right = clamp(box.right + pad, 0, width)
    const bottom = clamp(box.bottom + pad, 0, height)
    // Concentric with the element: its own radius plus the padding around it.
    const radius = (parseFloat(style.borderTopLeftRadius) || 0) + pad

    hole.value = { x, y, width: right - x, height: bottom - y, radius }
  }

  /** Scroll and resize fire in bursts; one measurement per frame is all the screen can show. */
  function schedule() {
    if (frame) return

    frame = requestAnimationFrame(() => {
      frame = 0
      measure()
    })
  }

  function waitFor(name: string, isCurrent: () => boolean): Promise<HTMLElement | null> {
    return new Promise((resolve) => {
      const found = findTarget(name)
      if (found) {
        resolve(found)

        return
      }

      let settled = false
      const finish = (el: HTMLElement | null) => {
        if (settled) return
        settled = true
        observer.disconnect()
        clearTimeout(timer)
        resolve(el)
      }
      const observer = new MutationObserver(() => {
        if (!isCurrent()) finish(null)
        else {
          const el = findTarget(name)
          if (el) finish(el)
        }
      })
      observer.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class', 'style', 'data-tour'],
      })
      const timer = setTimeout(() => finish(null), RESOLVE_TIMEOUT_MS)
    })
  }

  /** Brings the element into view, then waits for it to stop moving before it is measured. */
  async function settle(el: HTMLElement, isCurrent: () => boolean, reducedMotion: boolean) {
    const box = el.getBoundingClientRect()
    const { height } = readViewport()
    if (box.top < 0 || box.bottom > height) {
      el.scrollIntoView({
        block: scrollBlockFor(box.height, height),
        behavior: reducedMotion ? 'auto' : 'smooth',
      })
    }

    let previous = el.getBoundingClientRect()
    let stable = 0
    for (let frames = 0; frames < MAX_SETTLE_FRAMES && stable < STABLE_FRAMES; frames += 1) {
      await nextFrame()
      if (!isCurrent()) return

      const current = el.getBoundingClientRect()
      stable = sameBox(previous, current) ? stable + 1 : 0
      previous = current
    }
  }

  function follow(el: HTMLElement) {
    target = el
    measure()

    // The dashboard cards grow as their data lands; the hole has to grow with them.
    if (typeof ResizeObserver !== 'undefined') {
      resizeObserver = new ResizeObserver(schedule)
      resizeObserver.observe(el)
    }
    // A target can leave while shown — the report form gives way to its feedback card on submit.
    removalObserver = new MutationObserver(() => {
      if (!el.isConnected || el.getClientRects().length === 0) {
        release()
        onLost?.()
      }
    })
    removalObserver.observe(document.body, { childList: true, subtree: true })
  }

  /**
   * Resolves the step's target and starts following it. Null when it never rendered, or when the
   * tour moved on while waiting — `isCurrent` is checked after every wait.
   */
  async function acquire(
    name: string,
    isCurrent: () => boolean,
    reducedMotion: boolean,
  ): Promise<HTMLElement | null> {
    release()

    const el = await waitFor(name, isCurrent)
    if (!el || !isCurrent()) return null

    await settle(el, isCurrent, reducedMotion)
    if (!isCurrent()) return null

    follow(el)

    return el
  }

  function release() {
    resizeObserver?.disconnect()
    removalObserver?.disconnect()
    resizeObserver = undefined
    removalObserver = undefined
    target = null
    hole.value = null
  }

  function activate(lost: () => void) {
    onLost = lost
    viewport.value = readViewport()
    window.addEventListener('scroll', schedule, { capture: true, passive: true })
    window.addEventListener('resize', schedule)
    window.visualViewport?.addEventListener('resize', schedule)
  }

  function deactivate() {
    release()
    cancelAnimationFrame(frame)
    frame = 0
    onLost = null
    window.removeEventListener('scroll', schedule, { capture: true })
    window.removeEventListener('resize', schedule)
    window.visualViewport?.removeEventListener('resize', schedule)
  }

  return {
    hole: readonly(hole),
    viewport: readonly(viewport),
    acquire,
    release,
    activate,
    deactivate,
  }
}
