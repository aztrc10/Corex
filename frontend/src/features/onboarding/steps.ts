import { DESIRED_RETENTION } from '@/shared/utils/memory'

/** Views that render an example while the tour stands on them, because a new account has none. */
export type TourDemo = 'curve' | 'progress' | 'schedule'

/** What the tour learns along the way that later steps need to build their route. */
export type TourContext = {
  /** The pattern the detail and progress steps open: the first row of the catalogue. */
  patternSlug: string | null
}

export type TourStep = {
  /** Stable key. This is what a reload resumes from, never the position in the list. */
  id: string
  routeName: string
  /** Route params, or null while the tour does not know them yet. */
  params?: (context: TourContext) => Record<string, string> | null
  /** Value of the `data-tour` attribute on the element to spotlight. */
  target: string
  /** First line: what this is for in the spaced-repetition loop. */
  title: string
  /** Second line: the consequence, or the action to take. */
  body: string
  demo?: TourDemo
  /** The tour waits for the user to reach this route instead of offering "Continuar". */
  interactive?: { advanceOnRoute: string }
}

export type TourSection = { label: string; icon: string }

/**
 * Where each step stands, named the way the app names it: the nav's own labels and icons, and the
 * pattern tabs for the pages under a pattern. The overlay blurs the nav, so the card has to say
 * which section the user is in — in the words they will see once it lifts.
 */
const SECTIONS: Record<string, TourSection> = {
  dashboard: { label: 'Resumen', icon: 'bi-speedometer2' },
  patterns: { label: 'Patrones', icon: 'bi-diagram-3' },
  'patterns.show': { label: 'Patrones · Detalle', icon: 'bi-diagram-3' },
  'patterns.progress': { label: 'Patrones · Progreso', icon: 'bi-diagram-3' },
  schedule: { label: 'Repasos', icon: 'bi-calendar3' },
  reports: { label: 'Reports', icon: 'bi-journal-text' },
  'reports.create': { label: 'Reports · Registrar intento', icon: 'bi-journal-text' },
  roadmap: { label: 'Roadmap', icon: 'bi-diagram-2' },
}

export function sectionOf(step: TourStep): TourSection | null {
  return SECTIONS[step.routeName] ?? null
}

// A full templated string, never a sentence assembled around a number: word order is not
// guaranteed to survive around a variable.
const TARGET = `${Math.round(DESIRED_RETENTION * 100)}%`

const withPattern = (context: TourContext) =>
  context.patternSlug ? { pattern: context.patternSlug } : null

/**
 * Each step renders in two lines: `steps.spec.ts` caps the bold line at 42 characters and the
 * second at 49, which is what fits the card's 312px text column (14px semibold and 13px regular).
 */
export const ONBOARDING_STEPS: TourStep[] = [
  {
    id: 'summary',
    routeName: 'dashboard',
    target: 'summary',
    demo: 'curve',
    title: 'El resumen te dice qué repasar hoy.',
    body: 'El algoritmo fija cada fecha según tus intentos.',
  },
  {
    id: 'curve',
    routeName: 'dashboard',
    target: 'curve',
    demo: 'curve',
    title: 'Aquí ves tu retención del último patrón.',
    body: `Cae con los días; bajo el ${TARGET} toca repasar.`,
  },
  {
    id: 'strength',
    routeName: 'dashboard',
    target: 'strength',
    demo: 'curve',
    title: 'La fuerza dice cuánto dura cada recuerdo.',
    body: 'Frágil se olvida en días; sólido, en semanas.',
  },
  {
    id: 'catalogue',
    routeName: 'patterns',
    target: 'catalogue',
    title: 'Corex programa patrones, no problemas.',
    body: 'Cada patrón tiene su propia memoria y su fecha.',
  },
  {
    id: 'pattern-detail',
    routeName: 'patterns.show',
    params: withPattern,
    target: 'pattern-detail',
    title: 'El detalle junta problemas y tu estado.',
    body: 'Resuelve cualquiera: todos suman a este patrón.',
  },
  {
    id: 'pattern-progress',
    routeName: 'patterns.progress',
    params: withPattern,
    target: 'pattern-progress',
    demo: 'progress',
    title: 'Progreso predice cuándo lo olvidarás.',
    body: 'Cada intento que registras afina la predicción.',
  },
  {
    id: 'schedule',
    routeName: 'schedule',
    target: 'schedule-calendar',
    demo: 'schedule',
    title: 'Aquí caen tus repasos, día por día.',
    body: 'Se programan solos a partir de tus intentos.',
  },
  {
    id: 'schedule-day',
    routeName: 'schedule',
    target: 'schedule-day',
    demo: 'schedule',
    title: 'Cada marca es un patrón que vence ese día.',
    body: `Si pasa la fecha, tu retención ya bajó del ${TARGET}.`,
  },
  {
    id: 'history',
    routeName: 'reports',
    target: 'report-history',
    title: 'Tu historial: cada intento y cómo te fue.',
    body: 'Fallar acerca el repaso; acertar fácil lo aleja.',
  },
  {
    id: 'report-create',
    routeName: 'reports',
    target: 'report-create',
    interactive: { advanceOnRoute: 'reports.create' },
    title: 'Sin intentos, no hay nada que calcular.',
    body: 'Pulsa «Registrar intento» para continuar.',
  },
  {
    id: 'report-form',
    routeName: 'reports.create',
    target: 'report-form',
    title: 'Elige problema, patrón y cómo te fue.',
    body: 'Al guardar, se recalcula la memoria del patrón.',
  },
  {
    id: 'roadmap',
    routeName: 'roadmap',
    target: 'roadmap-board',
    title: 'Opcional: el roadmap sugiere qué sigue.',
    body: 'Cada patrón se abre con sus prerrequisitos.',
  },
]
