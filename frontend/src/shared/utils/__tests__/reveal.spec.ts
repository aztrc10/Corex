import { describe, expect, it, vi } from 'vitest'

import { revealStart } from '@/shared/utils/reveal'

// jsdom lays nothing out: the element reports wherever the test puts it.
function elementAt(top: number) {
  const el = document.createElement('div')
  el.tabIndex = -1
  el.getBoundingClientRect = () => ({ top }) as DOMRect
  el.scrollIntoView = vi.fn<(options?: ScrollIntoViewOptions) => void>()
  document.body.append(el)

  return el
}

describe('revealStart', () => {
  it('scrolls a start above the viewport into view and focuses it', () => {
    const el = elementAt(-300)

    revealStart(el, { focus: true })

    expect(el.scrollIntoView).toHaveBeenCalledWith({ block: 'start', behavior: 'smooth' })
    expect(document.activeElement).toBe(el)
  })

  it('leaves a start already in view where it is', () => {
    const el = elementAt(40)

    revealStart(el)

    expect(el.scrollIntoView).not.toHaveBeenCalled()
  })
})
