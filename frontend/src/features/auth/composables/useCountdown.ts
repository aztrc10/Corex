import { computed, ref } from 'vue'
import { useIntervalFn } from '@vueuse/core'

/**
 * Client-side wait before an action can run again (a resend, a throttled login). It counts against
 * a deadline rather than ticks, so a throttled background tab still unlocks on time. The server's
 * rate limit stays authoritative.
 */
export function useCountdown() {
  const remaining = ref(0)
  let readyAt = 0

  const { pause, resume } = useIntervalFn(
    () => {
      remaining.value = Math.max(0, Math.ceil((readyAt - Date.now()) / 1000))
      if (!remaining.value) pause()
    },
    1000,
    { immediate: false },
  )

  /** Counts down to a deadline (epoch ms), so a wait kept elsewhere resumes where it was. */
  function until(deadline: number) {
    readyAt = deadline
    remaining.value = Math.max(0, Math.ceil((readyAt - Date.now()) / 1000))
    if (remaining.value) resume()
    else pause()
  }

  function start(seconds: number) {
    until(Date.now() + seconds * 1000)
  }

  const label = computed(
    () => `${Math.floor(remaining.value / 60)}:${String(remaining.value % 60).padStart(2, '0')}`,
  )

  return { label, ready: computed(() => remaining.value === 0), start, until }
}
