import { onBeforeUnmount, readonly, ref, type Ref } from 'vue'

/**
 * Reactive `matchMedia`, for the rare case where a breakpoint has to pick between two *different*
 * component trees rather than restyle one. Prefer Tailwind's responsive classes: reach for this
 * only when both branches cannot be mounted at once — a teleported dialog, a canvas, a listener.
 *
 * Returns `false` wherever `matchMedia` is unavailable (jsdom), so callers get the simpler branch.
 */
export function useMediaQuery(query: string): Readonly<Ref<boolean>> {
  const matches = ref(false)
  const list = typeof window === 'undefined' ? undefined : window.matchMedia?.(query)

  if (list) {
    matches.value = list.matches

    const onChange = (event: MediaQueryListEvent) => {
      matches.value = event.matches
    }

    list.addEventListener('change', onChange)
    onBeforeUnmount(() => list.removeEventListener('change', onChange))
  }

  return readonly(matches)
}
