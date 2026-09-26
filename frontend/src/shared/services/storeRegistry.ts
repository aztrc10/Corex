import type { PiniaPluginContext, Store } from 'pinia'

// Stores that own the session itself; everything else holds data of the signed-in account.
const SESSION_STORES = new Set(['auth'])

const stores = new Set<Store>()

/** Pinia plugin: remembers every store as it is created so a session change can reset them. */
export function storeRegistry({ store }: PiniaPluginContext) {
  stores.add(store)
}

/**
 * Resets every account-scoped store. Logout and account switches are in-app navigations (no
 * reload), so without this the next account would see the previous account's cached data.
 */
export function resetUserStores() {
  for (const store of stores) {
    if (!SESSION_STORES.has(store.$id)) store.$reset()
  }
}
