import type { RouteLocationRaw } from 'vue-router'

/** The report form with this catalog problem already chosen in step 01. */
export function reportProblemRoute(slug: string): RouteLocationRaw {
  return { name: 'reports.create', query: { problem: slug } }
}

/** The report form in "not in the catalog" mode, with this judge link already filled in. */
export function reportOutsideRoute(url: string): RouteLocationRaw {
  return { name: 'reports.create', query: { url } }
}
