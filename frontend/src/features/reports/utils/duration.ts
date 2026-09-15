const MAX_SECONDS = 59

/** Keeps only digits, so signs, decimals and exponents never reach the duration fields. */
export function digitsOnly(value: string): string {
  return value.replace(/\D/g, '')
}

/** Spanish error for the (digit-only) seconds field, or '' when it is valid. */
export function durationError(seconds: string): string {
  return seconds !== '' && Number(seconds) > MAX_SECONDS ? 'Los segundos van de 0 a 59.' : ''
}

/** Minutes and seconds as the milliseconds the API expects; null when both are empty. */
export function toReviewDuration(minutes: string, seconds: string): number | null {
  if (minutes === '' && seconds === '') return null

  return (Number(minutes || 0) * 60 + Number(seconds || 0)) * 1000
}
