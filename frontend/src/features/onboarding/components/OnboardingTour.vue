<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'

import OnboardingCard from '@/features/onboarding/components/OnboardingCard.vue'
import { useSpotlight } from '@/features/onboarding/composables/useSpotlight'
import { useTourNavigation } from '@/features/onboarding/composables/useTourNavigation'
import { useOnboardingStore } from '@/features/onboarding/stores/onboardingStore'
import { canCutHole, collapsed, holePath, type Hole } from '@/features/onboarding/utils/holePath'
import { placeCard } from '@/features/onboarding/utils/placement'

const store = useOnboardingStore()
const spot = useSpotlight()
const nav = useTourNavigation()

/** The focus moving to its next target: opening at it, or gliding across the same page. */
const MOVE_MS = 300
/** Closing before a route change and the card leaving: shorter and softer than the entrance. */
const LEAVE_MS = 150
/** A decelerating ease-out. */
const EASE = 'cubic-bezier(0.2, 0, 0, 1)'

const reducedMotion =
  typeof window !== 'undefined' &&
  (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false)
/** Without `clip-path: path()` there is no overlay at all — the tour fails open, never covered. */
const cutsHole = canCutHole()

/** The hole as drawn. It follows the live target between moves and is animated during them. */
const hole = ref<Hole | null>(null)
const holeMs = ref(0)
const following = ref(false)
const target = ref<HTMLElement | null>(null)
const card = ref<HTMLElement | null>(null)
const cardHeight = ref(0)
/** `hidden` is where an entrance starts (8px low); `leaving` is where an exit ends (4px low). */
const cardState = ref<'hidden' | 'shown' | 'leaving'>('hidden')

/** Every step change bumps it; an older run finding it moved on stops at its next await. */
let run = 0
let lastRoute: string | null = null
let direction: 1 | -1 = 1
let cardObserver: ResizeObserver | undefined

const wait = (ms: number) =>
  new Promise<void>((resolve) => setTimeout(resolve, reducedMotion ? 0 : ms))
const frame = () => new Promise<void>((resolve) => requestAnimationFrame(() => resolve()))

watch(
  () => spot.hole.value,
  (live) => {
    if (following.value && live) hole.value = { ...live }
  },
)

/** A hole shrunk to nothing in the middle of the screen: the whole page veiled. */
function veiled(): Hole {
  const { width, height } = spot.viewport.value

  return collapsed({ x: 0, y: 0, width, height })
}

async function closeHole() {
  following.value = false
  if (!hole.value) {
    hole.value = veiled()

    return
  }

  holeMs.value = LEAVE_MS
  hole.value = collapsed(hole.value)
  await wait(LEAVE_MS)
  holeMs.value = 0
}

/** Across routes the hole opens at the new target instead of gliding from the old page. */
async function openHole(to: Hole) {
  following.value = false
  holeMs.value = 0
  hole.value = collapsed(to)
  await frame()
  await frame()
  holeMs.value = MOVE_MS
  hole.value = { ...to }
  await wait(MOVE_MS)
  holeMs.value = 0
  catchUp()
}

async function glideHole(to: Hole) {
  following.value = false
  holeMs.value = MOVE_MS
  hole.value = { ...to }
  await wait(MOVE_MS)
  holeMs.value = 0
  catchUp()
}

/**
 * Back to following the live target. Whatever it did during the animation — a page title gaining
 * its subtitle as the summary loads — was measured but not drawn, so the hole takes the latest box.
 */
function catchUp() {
  following.value = true
  if (spot.hole.value) hole.value = { ...spot.hole.value }
}

async function hideCard() {
  if (cardState.value !== 'shown') return

  cardState.value = 'leaving'
  await wait(LEAVE_MS)
  cardState.value = 'hidden'
}

/**
 * One pass per step: hide → navigate → resolve → settle → show. Nothing is measured before the
 * view it belongs to exists and has stopped moving.
 */
async function show(index: number) {
  const token = ++run
  const isCurrent = () => token === run && store.active && !store.paused
  const step = store.steps[index]
  if (!step) return

  const sameRoute = lastRoute === step.routeName && following.value
  following.value = false
  await Promise.all([hideCard(), sameRoute ? Promise.resolve() : closeHole()])
  if (!isCurrent()) return

  const outcome = await nav.ensureRoute(step)
  if (!isCurrent()) return
  if (outcome === 'unresolvable') {
    // The pattern steps need a slug the catalogue has not handed over (an empty catalogue):
    // carry on in the direction of travel rather than stop on a page that cannot open.
    const skipTo = index + direction
    if (skipTo >= 0 && skipTo < store.total) {
      store.goTo(skipTo)

      return
    }
  }
  lastRoute = step.routeName

  const el = await spot.acquire(step.target, isCurrent, reducedMotion)
  if (!isCurrent()) return
  target.value = el

  if (el && spot.hole.value) {
    await (sameRoute ? glideHole(spot.hole.value) : openHole(spot.hole.value))
    if (!isCurrent()) return
  } else {
    // The target never rendered: keep the page veiled and pin the card, so the tour can still
    // move on instead of stranding the user on an empty frame.
    hole.value = veiled()
  }

  await nextTick()
  cardState.value = 'shown'
  focusInitial()
}

/** Off a tour route: drop everything on screen but keep the step, to pick it up on return. */
function suspend() {
  run += 1
  spot.release()
  following.value = false
  hole.value = null
  target.value = null
  cardState.value = 'hidden'
  lastRoute = null
}

const placement = computed(() => {
  const drawn = hole.value && target.value && hole.value.width > 0 ? hole.value : null

  return placeCard(drawn, cardHeight.value, spot.viewport.value)
})

const cardStyle = computed(() => {
  const { inlineStart, width, maxHeight, anchor, offset } = placement.value
  const base = {
    insetInlineStart: `${inlineStart}px`,
    width: `${width}px`,
    maxHeight: `${maxHeight}px`,
  }

  return anchor === 'top'
    ? { ...base, top: `${offset}px` }
    : { ...base, bottom: `calc(${offset}px + env(safe-area-inset-bottom))` }
})

const CARD_STATE_CLASS = {
  hidden: 'pointer-events-none translate-y-2 opacity-0 transition-none',
  shown: 'translate-y-0 opacity-100 transition-[opacity,translate] duration-300 ease-out',
  leaving:
    'pointer-events-none translate-y-1 opacity-0 transition-[opacity,translate] duration-150 ease-out',
}

// Geometry below is physical on purpose: it mirrors `getBoundingClientRect`, which reports
// physical coordinates whatever the writing direction. Only the card is placed logically.
const overlayStyle = computed(() => {
  if (!hole.value) return undefined
  const { width, height } = spot.viewport.value

  return {
    clipPath: holePath(width, height, hole.value),
    transition: holeMs.value ? `clip-path ${holeMs.value}ms ${EASE}` : 'none',
  }
})

const ringStyle = computed(() => {
  if (!hole.value) return undefined
  const { x, y, width, height, radius } = hole.value
  const moving = holeMs.value
    ? ['transform', 'width', 'height', 'border-radius', 'opacity']
        .map((property) => `${property} ${holeMs.value}ms ${EASE}`)
        .join(', ')
    : 'none'

  return {
    transform: `translate(${x}px, ${y}px)`,
    width: `${width}px`,
    height: `${height}px`,
    borderRadius: `${radius}px`,
    opacity: width > 0 ? 1 : 0,
    transition: moving,
  }
})

/** Clicks outside the hole hit the overlay; this covers the hole itself, except where the user
 * has to press the spotlit control for real. */
const shieldStyle = computed(() => {
  if (!hole.value || hole.value.width === 0 || store.step?.interactive) return undefined
  const { x, y, width, height } = hole.value

  return { transform: `translate(${x}px, ${y}px)`, width: `${width}px`, height: `${height}px` }
})

/** Focus cycles through the card — and through the spotlit control on the interactive step. */
function focusables(): HTMLElement[] {
  const buttons = [...(card.value?.querySelectorAll<HTMLElement>('button:not([disabled])') ?? [])]

  return store.step?.interactive && target.value ? [target.value, ...buttons] : buttons
}

function focusInitial() {
  const primary = store.step?.interactive
    ? target.value
    : card.value?.querySelector<HTMLElement>('[data-primary]')

  ;(primary ?? focusables()[0])?.focus({ preventScroll: true })
}

function trapFocus(event: KeyboardEvent) {
  const items = focusables()
  const first = items[0]
  const last = items[items.length - 1]
  if (!first || !last) return

  const active = document.activeElement as HTMLElement | null
  const inside = active ? items.includes(active) : false
  if (event.shiftKey && (active === first || !inside)) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && (active === last || !inside)) {
    event.preventDefault()
    first.focus()
  }
}

function onKeydown(event: KeyboardEvent) {
  if (!store.active || store.paused) return

  if (event.key === 'Escape') {
    event.preventDefault()
    store.end()
  } else if (event.key === 'Tab') {
    trapFocus(event)
  } else if (cardState.value !== 'shown') {
    return
  } else if (event.key === 'ArrowRight' && !store.step?.interactive) {
    event.preventDefault()
    store.next()
  } else if (event.key === 'ArrowLeft' && !store.isFirst) {
    event.preventDefault()
    store.prev()
  }
}

function teardown() {
  run += 1
  nav.detach()
  spot.deactivate()
  window.removeEventListener('keydown', onKeydown)
  document.body.style.overflowX = ''
  following.value = false
  hole.value = null
  target.value = null
  cardState.value = 'hidden'
  lastRoute = null
}

watch(
  () => store.active,
  async (active) => {
    if (!active) {
      teardown()

      return
    }

    // Vertical scrolling stays live: targets further down the page are scrolled to. Only the
    // horizontal axis is pinned shut.
    document.body.style.overflowX = 'hidden'
    window.addEventListener('keydown', onKeydown)
    // A target that disappears while shown is looked for again on the same step.
    spot.activate(() => {
      if (store.active && !store.paused) show(store.stepIndex)
    })
    nav.attach()
    // Text that reflows once the web font arrives must not pass for a settled layout.
    await document.fonts?.ready
    if (store.active && !store.paused) show(store.stepIndex)
  },
  { immediate: true },
)

watch(
  () => store.stepIndex,
  (index, previous) => {
    if (!store.active || store.paused) return

    direction = index >= previous ? 1 : -1
    show(index)
  },
)

watch(
  () => store.paused,
  (paused) => {
    if (!store.active) return
    if (paused) suspend()
    else show(store.stepIndex)
  },
)

onMounted(() => {
  if (typeof ResizeObserver === 'undefined' || !card.value) return

  cardObserver = new ResizeObserver(([entry]) => {
    cardHeight.value = entry?.contentRect.height ?? 0
  })
  cardObserver.observe(card.value)
})

onBeforeUnmount(() => {
  cardObserver?.disconnect()
  teardown()
})
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-300 ease-out motion-reduce:transition-none"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-150 ease-out motion-reduce:transition-none"
      leave-to-class="opacity-0"
    >
      <div
        v-if="store.active && !store.paused && hole"
        class="pointer-events-none fixed inset-0 z-60"
        style="isolation: isolate"
      >
        <div
          v-if="cutsHole"
          data-tour-overlay
          class="pointer-events-auto fixed inset-0 bg-canvas/40 backdrop-blur-[6px]"
          :style="overlayStyle"
        />
        <div
          v-if="cutsHole && shieldStyle"
          data-tour-shield
          class="pointer-events-auto fixed top-0 left-0"
          :style="shieldStyle"
        />
        <div
          v-if="target"
          data-tour-ring
          class="pointer-events-none fixed top-0 left-0 border-2 border-primary"
          :style="ringStyle"
        />
      </div>
    </Transition>

    <div
      v-show="store.active && !store.paused"
      ref="card"
      role="dialog"
      aria-label="Tutorial de bienvenida"
      class="fixed z-61 overflow-y-auto"
      :class="CARD_STATE_CLASS[cardState]"
      :style="cardStyle"
      :aria-hidden="cardState !== 'shown'"
    >
      <OnboardingCard
        v-if="store.step"
        :step="store.step"
        :index="store.stepIndex"
        :total="store.total"
        :is-first="store.isFirst"
        :is-last="store.isLast"
        @next="store.next()"
        @prev="store.prev()"
        @skip="store.end()"
      />
    </div>
  </Teleport>
</template>
