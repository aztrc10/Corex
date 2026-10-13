import { describe, expect, it } from 'vitest'
import { createMemoryHistory, type RouteLocationNormalized } from 'vue-router'

import { createAppRouter } from '@/app/router'
import { pageTransition } from '@/app/router/pageTransition'

const router = createAppRouter(createMemoryHistory())
const scrollBehavior = router.options.scrollBehavior!

// Resolved routes carry everything the hook reads: name, path and meta.
function at(path: string) {
  return router.resolve(path) as RouteLocationNormalized
}

describe('scrollBehavior', () => {
  it('opens another screen at its top', async () => {
    expect(await scrollBehavior(at('/app/roadmap'), at('/app/problems'), null)).toEqual({ top: 0 })
  })

  it('returns to the saved position on back and forward', async () => {
    const saved = { left: 0, top: 480 }

    expect(await scrollBehavior(at('/app/problems'), at('/app/roadmap'), saved)).toEqual(saved)
  })

  it('keeps the position when only the query changes', async () => {
    const preset = at('/app/reports/new?problem=two-sum')

    expect(await scrollBehavior(preset, at('/app/reports/new'), null)).toBe(false)
  })

  it('waits for the outgoing page to leave before scrolling', async () => {
    pageTransition.leave()
    let scrolled = false
    const pending = scrollBehavior(at('/app/roadmap'), at('/app/problems'), null)
    void Promise.resolve(pending).then(() => (scrolled = true))

    await Promise.resolve()
    expect(scrolled).toBe(false)

    pageTransition.left()
    await pending
    expect(scrolled).toBe(true)
  })
})
