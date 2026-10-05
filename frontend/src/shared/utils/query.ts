/** What a list store holds about its last request, as `isKnownEmpty` reads it. */
interface ListAnswer {
  status: 'idle' | 'loading' | 'ok' | 'error'
  items: readonly unknown[]
  /** `queryKey` of the query the last answer belongs to; null before the first one. */
  answeredFor: string | null
}

/** Identity of a list query: the params it sends. Unset (`undefined`) params drop out, as on the wire. */
export const queryKey = (params: object): string => JSON.stringify(params)

/**
 * Whether the list is known to be empty for the query `key`. It is once the API answered with
 * nothing, and it stays so while the same query reloads: stores outlive their pages, so a revisit
 * keeps its empty state on screen instead of flashing a skeleton. A different query (new filters)
 * is unknown until it answers. `ok` also covers a rejected filter, whose last answer stays.
 */
export function isKnownEmpty({ status, items, answeredFor }: ListAnswer, key: string): boolean {
  if (items.length > 0) return false

  return status === 'ok' || (status === 'loading' && answeredFor === key)
}
