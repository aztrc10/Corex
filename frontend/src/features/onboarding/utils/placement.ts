import type { Box } from '@/features/onboarding/utils/holePath'

/** Widest the card grows; on a phone it shrinks to the viewport minus both margins instead. */
export const CARD_MAX_WIDTH = 344
/** Distance the card always keeps from every viewport edge. */
export const MARGIN = 16
/** Distance between the card and the spotlit hole. */
export const GAP = 12

export type Viewport = { width: number; height: number }

export type Side = 'below' | 'above' | 'trailing' | 'leading' | 'pinned'

export type CardPlacement = {
  side: Side
  /** Distance from the viewport's inline-start edge. */
  inlineStart: number
  width: number
  /** Which viewport edge `offset` is measured from; bottom anchors add the safe-area inset in CSS. */
  anchor: 'top' | 'bottom'
  offset: number
  /** The card scrolls inside this height rather than ever leaving the viewport. */
  maxHeight: number
}

function clamp(value: number, min: number, max: number): number {
  return Math.min(max, Math.max(min, value))
}

/**
 * Where the tour card goes for a given hole.
 *
 * It tries below, above, beside (trailing, then leading) and only then pins itself to the bottom —
 * a cascade measured against the real card and the real hole rather than a device breakpoint, so
 * a phone still gets the card right next to a small target.
 *
 * It can never overflow horizontally: the width is capped at `viewport − 2 × MARGIN`, so the clamp
 * interval `[MARGIN, viewport − MARGIN − width]` is never empty and every branch lands inside it.
 */
export function placeCard(hole: Box | null, cardHeight: number, viewport: Viewport): CardPlacement {
  const width = Math.max(0, Math.min(CARD_MAX_WIDTH, viewport.width - MARGIN * 2))
  const maxHeight = Math.max(0, viewport.height - MARGIN * 2)
  const height = Math.min(cardHeight, maxHeight)

  const lastStart = Math.max(MARGIN, viewport.width - MARGIN - width)
  const lastTop = Math.max(MARGIN, viewport.height - MARGIN - height)
  const inline = (start: number) => clamp(start, MARGIN, lastStart)
  const top = (offset: number) => clamp(offset, MARGIN, lastTop)
  const centred = inline((viewport.width - width) / 2)

  // Last resort, bottom only. A top sheet is never needed: the one hole it would clear is a hole
  // with room above it, and "above" has already placed the card there, centred on the hole.
  const pinned: CardPlacement = {
    side: 'pinned',
    inlineStart: centred,
    width,
    anchor: 'bottom',
    offset: MARGIN,
    maxHeight,
  }

  if (!hole) return pinned

  const centreX = hole.x + hole.width / 2
  const centreY = hole.y + hole.height / 2
  const beside = (inlineStart: number, side: 'trailing' | 'leading'): CardPlacement => ({
    side,
    inlineStart: inline(inlineStart),
    width,
    anchor: 'top',
    offset: top(centreY - height / 2),
    maxHeight,
  })

  const belowTop = hole.y + hole.height + GAP
  if (belowTop + height <= viewport.height - MARGIN) {
    const offset = top(belowTop)

    return {
      side: 'below',
      inlineStart: inline(centreX - width / 2),
      width,
      anchor: 'top',
      offset,
      maxHeight,
    }
  }

  const aboveTop = hole.y - GAP - height
  if (aboveTop >= MARGIN) {
    const offset = top(aboveTop)

    return {
      side: 'above',
      inlineStart: inline(centreX - width / 2),
      width,
      anchor: 'top',
      offset,
      maxHeight,
    }
  }

  const trailingStart = hole.x + hole.width + GAP
  if (trailingStart + width <= viewport.width - MARGIN) return beside(trailingStart, 'trailing')

  const leadingStart = hole.x - GAP - width
  if (leadingStart >= MARGIN) return beside(leadingStart, 'leading')

  return pinned
}
