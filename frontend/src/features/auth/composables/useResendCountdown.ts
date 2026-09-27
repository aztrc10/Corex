import { computed, ref } from 'vue'
import { useIntervalFn } from '@vueuse/core'

const WAIT_SECONDS = 45

/**
 * Client-side pause between resend requests. It counts against a deadline rather than ticks, so a
 * throttled background tab still unlocks on time. The server's rate limit stays authoritative.
 */
export function useResendCountdown() {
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

  function restart() {
    readyAt = Date.now() + WAIT_SECONDS * 1000
    remaining.value = WAIT_SECONDS
    resume()
  }

  const label = computed(
    () => `${Math.floor(remaining.value / 60)}:${String(remaining.value % 60).padStart(2, '0')}`,
  )

  return { label, canResend: computed(() => remaining.value === 0), restart }
}
