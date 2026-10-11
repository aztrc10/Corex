import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia, type Pinia } from 'pinia'
import { defineComponent, h } from 'vue'
import { createMemoryHistory, createRouter, RouterView, useRouter, type Router } from 'vue-router'
import { mount, type VueWrapper } from '@vue/test-utils'

import { useAuthStore } from '@/features/auth/stores/authStore'
import OnboardingTour from '@/features/onboarding/components/OnboardingTour.vue'
import * as onboardingService from '@/features/onboarding/services/onboardingService'
import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore'
import { ONBOARDING_STEPS } from '@/features/onboarding/steps'
import type { User } from '@/features/auth/services/authService'

vi.mock('@/features/onboarding/services/onboardingService')

const VIEWPORT = { width: 1000, height: 800 }

/** Where each target sits. Distinct boxes, so the ring's position says which one is spotlit. */
const BOXES: Record<string, { x: number; y: number; width: number; height: number }> = {
  summary: { x: 100, y: 40, width: 600, height: 40 },
  curve: { x: 100, y: 120, width: 500, height: 200 },
  catalogue: { x: 100, y: 100, width: 800, height: 300 },
}
const FALLBACK_BOX = { x: 100, y: 100, width: 300, height: 100 }
/** The curve card keeps growing for this many reads, like a card whose data is still landing. */
const CURVE_GROWING_READS = 10
let curveReads = 0
/** Height the summary gains on top of its box, like a page title whose subtitle lands late. */
let summaryGrowth = 0

/**
 * jsdom lays nothing out. Every `data-tour` element gets a box from the table above and counts as
 * rendered; the curve grows for a while first, which is what makes the stale-run case observable.
 */
function stubLayout() {
  Object.defineProperty(document.documentElement, 'clientWidth', {
    configurable: true,
    value: VIEWPORT.width,
  })
  Object.defineProperty(document.documentElement, 'clientHeight', {
    configurable: true,
    value: VIEWPORT.height,
  })
  vi.spyOn(Element.prototype, 'getClientRects').mockImplementation(function (this: Element) {
    return (this.hasAttribute('data-tour') ? [{}] : []) as unknown as DOMRectList
  })
  vi.spyOn(Element.prototype, 'getBoundingClientRect').mockImplementation(function (this: Element) {
    const name = this.getAttribute('data-tour') ?? ''
    const box = { ...(BOXES[name] ?? FALLBACK_BOX) }
    if (name === 'curve' && curveReads < CURVE_GROWING_READS) {
      curveReads += 1
      box.height = 100 + curveReads * 10
    }
    if (name === 'summary') box.height += summaryGrowth

    return {
      ...box,
      left: box.x,
      top: box.y,
      right: box.x + box.width,
      bottom: box.y + box.height,
      toJSON: () => ({}),
    } as DOMRect
  })
  Element.prototype.scrollIntoView = vi.fn<() => void>()
  // Reduced motion turns every wait into 0 ms, so the suite does not sit through the animations.
  vi.stubGlobal(
    'matchMedia',
    vi.fn((query: string) => ({
      matches: query.includes('reduced-motion'),
      media: query,
      addEventListener: vi.fn<() => void>(),
      removeEventListener: vi.fn<() => void>(),
    })),
  )
  vi.stubGlobal('CSS', { supports: () => true })
}

/** A stand-in page that renders the given targets, like the real views do once loaded. */
function page(...targets: string[]) {
  return defineComponent({
    setup() {
      const router = useRouter()

      return () =>
        h(
          'div',
          targets.map((name) =>
            name === 'report-create'
              ? h(
                  'button',
                  { 'data-tour': name, onClick: () => router.push({ name: 'reports.create' }) },
                  'Registrar intento',
                )
              : h('div', { 'data-tour': name }),
          ),
        )
    },
  })
}

function makeRouter(): Router {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'dashboard', component: page('summary', 'curve') },
      { path: '/patterns', name: 'patterns', component: page('catalogue') },
      { path: '/patterns/:pattern', name: 'patterns.show', component: page('pattern-detail') },
      {
        path: '/patterns/:pattern/progress',
        name: 'patterns.progress',
        component: page('pattern-progress'),
      },
      { path: '/schedule', name: 'schedule', component: page('schedule-calendar', 'schedule-day') },
      { path: '/reports', name: 'reports', component: page('report-history', 'report-create') },
      { path: '/reports/new', name: 'reports.create', component: page('report-form') },
      { path: '/roadmap', name: 'roadmap', component: page('roadmap-board') },
      { path: '/account', name: 'account', component: page('practice-profile') },
      { path: '/elsewhere', name: 'elsewhere', component: page() },
    ],
  })
}

let wrapper: VueWrapper | null = null
let router: Router
let pinia: Pinia

async function mountTour(practice: User['practice'] = null) {
  await router.push('/')
  await router.isReady()

  useAuthStore().user = {
    id: 1,
    name: 'Ada',
    username: null,
    email: 'ada@corex.app',
    role: 'user',
    has_completed_onboarding: false,
    practice,
    last_login_at: null,
    created_at: '2026-01-01T00:00:00.000000Z',
  }

  const App = defineComponent({ render: () => [h(RouterView), h(OnboardingTour)] })
  wrapper = mount(App, { global: { plugins: [pinia, router] }, attachTo: document.body })

  const store = useOnboardingStore()
  store.start()

  return store
}

const indexOf = (id: string) => ONBOARDING_STEPS.findIndex((step) => step.id === id)
const cardText = () => document.querySelector('[role="dialog"]')?.textContent ?? ''
const ring = () => document.querySelector<HTMLElement>('[data-tour-ring]')
const primary = () => document.querySelector<HTMLButtonElement>('[role="dialog"] [data-primary]')
const isShown = () =>
  document.querySelector('[role="dialog"]')?.getAttribute('aria-hidden') === 'false'

/** The ring sits `PAD` (8px) outside its target. */
const ringAt = (name: string) => {
  const box = BOXES[name]!

  return `translate(${box.x - 8}px, ${box.y - 8}px)`
}

async function shownOn(stepId: string) {
  const step = ONBOARDING_STEPS[indexOf(stepId)]!
  await vi.waitFor(
    () => {
      expect(isShown()).toBe(true)
      expect(cardText()).toContain(step.title)
    },
    { timeout: 3000, interval: 10 },
  )
}

beforeEach(() => {
  pinia = createPinia()
  setActivePinia(pinia)
  vi.clearAllMocks()
  sessionStorage.clear()
  curveReads = CURVE_GROWING_READS
  summaryGrowth = 0
  stubLayout()
  vi.mocked(onboardingService.complete).mockResolvedValue(
    {} as Awaited<ReturnType<typeof onboardingService.complete>>,
  )
  router = makeRouter()
})

afterEach(() => {
  // Unmount rather than just wiping the DOM: the tour binds window listeners and a router hook,
  // and a leaked one would answer the next test with a stale store.
  wrapper?.unmount()
  wrapper = null
  document.body.innerHTML = ''
  vi.restoreAllMocks()
  vi.unstubAllGlobals()
})

describe('OnboardingTour', () => {
  it('opens on the first step, spotlighting its target through a single clipped overlay', async () => {
    await mountTour()

    await shownOn('summary')
    const overlay = document.querySelector<HTMLElement>('[data-tour-overlay]')
    expect(overlay?.style.clipPath).toMatch(/^path\(evenodd/)
    expect(ring()?.style.transform).toBe(ringAt('summary'))
    expect(document.body.textContent).toContain('1/11')
  })

  it('walks to the next route and spotlights what that page renders', async () => {
    const store = await mountTour()
    store.goTo(indexOf('curve'))
    await shownOn('curve')

    primary()!.click()

    await shownOn('catalogue')
    expect(router.currentRoute.value.name).toBe('patterns')
    expect(ring()?.style.transform).toBe(ringAt('catalogue'))
    // The nav is under the blur, so the card itself says where the user now is.
    expect(cardText()).toContain('Patrones')
    expect(cardText()).not.toContain('Resumen')
  })

  // The curve is still growing when the user moves on, so its run would settle *after* the
  // catalogue run. Without the run token it would then take the spotlight back to the curve.
  // The two moves are spaced out on purpose: two synchronous `next()` calls collapse into a
  // single watcher flush, and there would be no older run to go stale.
  it('settles only the last step when the user moves on before the previous one settled', async () => {
    const store = await mountTour()
    await shownOn('summary')
    curveReads = 0

    store.next()
    await new Promise((resolve) => setTimeout(resolve, 50))
    expect(curveReads).toBeGreaterThan(0)
    expect(curveReads).toBeLessThan(CURVE_GROWING_READS)
    store.next()

    await shownOn('catalogue')
    // Long enough for the curve to finish growing and its run to reach the end, had it survived.
    await new Promise((resolve) => setTimeout(resolve, 500))
    expect(ring()?.style.transform).toBe(ringAt('catalogue'))
    expect(store.step?.id).toBe('catalogue')
  })

  // While the hole opens it is drawn toward the box measured before, not the live one, so a
  // target that grows mid-animation has to be picked up once the animation ends.
  it('takes the box the target grew to while the hole was opening', async () => {
    vi.mocked(window.matchMedia).mockImplementation(
      (query: string) =>
        ({
          matches: false,
          media: query,
          addEventListener: vi.fn<() => void>(),
          removeEventListener: vi.fn<() => void>(),
        }) as unknown as MediaQueryList,
    )
    await mountTour()
    await vi.waitFor(() => expect(ring()?.style.transform).toBe(ringAt('summary')), {
      timeout: 3000,
      interval: 10,
    })
    expect(isShown()).toBe(false)

    summaryGrowth = 28
    window.dispatchEvent(new Event('resize'))

    await shownOn('summary')
    expect(ring()?.style.height).toBe(`${BOXES.summary!.height + 28 + 2 * 8}px`)
  })

  it('makes the user press the real button on the interactive step, then follows them', async () => {
    const store = await mountTour()
    store.goTo(indexOf('report-create'))
    await shownOn('report-create')

    expect(primary()).toBeNull()
    expect(document.querySelector('[data-tour-shield]')).toBeNull()

    document.querySelector<HTMLButtonElement>('button[data-tour="report-create"]')!.click()

    await shownOn('report-form')
    expect(router.currentRoute.value.name).toBe('reports.create')
    expect(store.step?.id).toBe('report-form')
  })

  it('shields the hole on every other step, so the spotlit element cannot be operated', async () => {
    await mountTour()

    await shownOn('summary')

    expect(document.querySelector('[data-tour-shield]')).not.toBeNull()
  })

  it('pauses on an unrelated route and resumes on the step’s own', async () => {
    const store = await mountTour()
    await shownOn('summary')

    await router.push('/elsewhere')
    await vi.waitFor(() => expect(store.paused).toBe(true))
    expect(document.querySelector('[data-tour-overlay]')).toBeNull()

    await router.push('/')
    await shownOn('summary')
    expect(store.paused).toBe(false)
  })

  it('follows the browser back to the previous route’s last step', async () => {
    const store = await mountTour()
    store.goTo(indexOf('catalogue'))
    await shownOn('catalogue')

    await router.push('/')

    await shownOn('curve')
    expect(store.step?.id).toBe('curve')
  })

  it('leaves on Escape and hands the horizontal axis back', async () => {
    const store = await mountTour()
    await shownOn('summary')
    expect(document.body.style.overflowX).toBe('hidden')

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))

    await vi.waitFor(() => expect(store.active).toBe(false))
    expect(document.body.style.overflowX).toBe('')
  })

  it('takes a competitor back to the summary on «Terminar», but leaves them in place on skip', async () => {
    const competitor: User['practice'] = {
      goal: 'competitive',
      level: 'advanced',
      platforms: ['codeforces'],
      ratings: {},
      known_pattern_ids: [],
      target_tier: 3,
    }
    const onLast = async () => {
      const store = await mountTour(competitor)
      store.goTo(store.total - 1)
      await vi.waitFor(
        () => {
          expect(router.currentRoute.value.name).toBe('account')
          expect(isShown()).toBe(true)
          expect(cardText()).toContain('Aquí actualizas tu rating cuando suba.')
        },
        { timeout: 3000, interval: 10 },
      )

      return store
    }

    const scrollTo = vi.spyOn(window, 'scrollTo').mockImplementation(() => {})
    const finishing = await onLast()
    primary()!.click()
    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('dashboard'))
    expect(finishing.active).toBe(false)
    await vi.waitFor(() => expect(scrollTo).toHaveBeenCalledWith({ top: 0 }))

    wrapper?.unmount()
    setActivePinia((pinia = createPinia()))
    router = makeRouter()
    const skipping = await onLast()
    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await vi.waitFor(() => expect(skipping.active).toBe(false))
    expect(router.currentRoute.value.name).toBe('account')
  })

  it('fails open without clip-path support: no overlay, the card still guides', async () => {
    vi.stubGlobal('CSS', { supports: () => false })
    await mountTour()

    await shownOn('summary')

    expect(document.querySelector('[data-tour-overlay]')).toBeNull()
    expect(ring()).not.toBeNull()
  })
})
