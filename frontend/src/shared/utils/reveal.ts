/**
 * Shows the start of content that just replaced what the user was looking at — a new page of
 * results, a confirmation — and optionally moves focus there, so a screen reader follows too.
 *
 * The element should carry `scroll-mt-header`: that margin keeps its start clear of the sticky
 * header, and also tells this whether the start is hidden under it. A start already in view is
 * left where it is.
 */
export function revealStart(el: HTMLElement | null | undefined, { focus = false } = {}) {
  if (!el) return

  const top = el.getBoundingClientRect().top
  const covered = parseFloat(getComputedStyle(el).scrollMarginTop) || 0
  if (top < covered || top > window.innerHeight) {
    const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
    el.scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' })
  }
  if (focus) el.focus({ preventScroll: true })
}
