import { describe, expect, it } from 'vitest'

import { CARD_MAX_WIDTH, GAP, MARGIN, placeCard } from '@/features/onboarding/utils/placement'
import type { Box } from '@/features/onboarding/utils/holePath'

const WIDTHS = [320, 375, 414, 768, 1024, 1440]
const HEIGHTS = [568, 800]
const CARD_HEIGHTS = [120, 220]

/** Holes in each corner, along each edge, in the centre, and one that fills the whole viewport. */
function holesFor(width: number, height: number): Box[] {
  const w = Math.min(160, width / 3)
  const h = 60

  return [
    { x: 0, y: 0, width: w, height: h },
    { x: width - w, y: 0, width: w, height: h },
    { x: 0, y: height - h, width: w, height: h },
    { x: width - w, y: height - h, width: w, height: h },
    { x: width / 2 - w / 2, y: 0, width: w, height: h },
    { x: width / 2 - w / 2, y: height - h, width: w, height: h },
    { x: 0, y: height / 2 - h / 2, width: w, height: h },
    { x: width - w, y: height / 2 - h / 2, width: w, height: h },
    { x: width / 2 - w / 2, y: height / 2 - h / 2, width: w, height: h },
    { x: 0, y: 0, width, height },
  ]
}

describe('placeCard', () => {
  // The guarantee the whole layout rests on: whatever the hole, the card stays inside the margins,
  // so a phone never gets a horizontal scrollbar from the tour.
  it('never crosses the margins, at any width, for any hole', () => {
    for (const width of WIDTHS) {
      for (const height of HEIGHTS) {
        for (const cardHeight of CARD_HEIGHTS) {
          for (const hole of holesFor(width, height)) {
            const card = placeCard(hole, cardHeight, { width, height })
            const drawn = Math.min(cardHeight, card.maxHeight)
            // Both anchors reduced to the card's top edge, so one check covers them.
            const top = card.anchor === 'top' ? card.offset : height - card.offset - drawn

            expect(card.inlineStart).toBeGreaterThanOrEqual(MARGIN)
            expect(card.inlineStart + card.width).toBeLessThanOrEqual(width - MARGIN)
            expect(top).toBeGreaterThanOrEqual(MARGIN)
            expect(top + drawn).toBeLessThanOrEqual(height - MARGIN)
          }
        }
      }
    }
  })

  it('shrinks to the viewport on a phone and caps at its own width on a desktop', () => {
    expect(placeCard(null, 120, { width: 375, height: 800 }).width).toBe(375 - MARGIN * 2)
    expect(placeCard(null, 120, { width: 1440, height: 800 }).width).toBe(CARD_MAX_WIDTH)
  })

  it('goes below a hole with room under it, centred on the hole', () => {
    const card = placeCard({ x: 400, y: 100, width: 200, height: 50 }, 120, {
      width: 1440,
      height: 800,
    })

    expect(card.side).toBe('below')
    expect(card.offset).toBe(100 + 50 + GAP)
    expect(card.inlineStart).toBe(500 - CARD_MAX_WIDTH / 2)
  })

  it('goes above a hole near the bottom', () => {
    const card = placeCard({ x: 400, y: 700, width: 200, height: 50 }, 120, {
      width: 1440,
      height: 800,
    })

    expect(card.side).toBe('above')
    expect(card.offset).toBe(700 - GAP - 120)
  })

  it('goes beside a hole too tall for anything above or below it', () => {
    const card = placeCard({ x: 100, y: 40, width: 500, height: 720 }, 200, {
      width: 1440,
      height: 800,
    })

    expect(card.side).toBe('trailing')
    expect(card.inlineStart).toBe(100 + 500 + GAP)
  })

  it('pins to the bottom when nothing fits around the hole', () => {
    const card = placeCard({ x: 0, y: 0, width: 375, height: 800 }, 200, {
      width: 375,
      height: 800,
    })

    expect(card.side).toBe('pinned')
    expect(card.anchor).toBe('bottom')
  })

  // A hole in the lower part of a phone screen is exactly the case a top sheet would exist for —
  // and "above" already handles it, anchored to the hole instead of the viewport.
  it('puts the card above a hole in the lower half instead of pinning a sheet over it', () => {
    const card = placeCard({ x: 0, y: 380, width: 375, height: 420 }, 200, {
      width: 375,
      height: 800,
    })

    expect(card.side).toBe('above')
    expect(card.offset + 200).toBeLessThanOrEqual(380 - GAP)
  })

  it('pins to the bottom when there is no hole to sit beside', () => {
    expect(placeCard(null, 120, { width: 1024, height: 800 }).side).toBe('pinned')
  })
})
