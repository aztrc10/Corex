import { DESIRED_RETENTION } from '@/shared/utils/memory'
import { upcomingInterview } from '@/shared/utils/practice'
import type { PracticeProfile } from 'types/practice'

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
  /** As the last step: where «Terminar» takes the user once the tour closes. */
  finishRoute?: string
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
  schedule: { label: 'Calendario', icon: 'bi-calendar3' },
  reports: { label: 'Intentos', icon: 'bi-journal-text' },
  'reports.create': { label: 'Intentos · Registrar intento', icon: 'bi-journal-text' },
  roadmap: { label: 'Roadmap', icon: 'bi-diagram-2' },
  account: { label: 'Mi cuenta', icon: 'bi-person-circle' },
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
    body: 'Corex fija cada fecha según tus intentos.',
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
    title: 'Progreso muestra cuándo toca repasarlo.',
    body: 'Cada intento registrado afina esa fecha.',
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
    body: 'Al guardar, Corex ajusta tu próximo repaso.',
  },
  {
    id: 'roadmap',
    routeName: 'roadmap',
    target: 'roadmap-board',
    title: 'Opcional: el roadmap sugiere qué sigue.',
    body: 'Tiers: de T1, fundamentos, a T5, especialista.',
  },
]

/** A step a goal adds to the tour, and the step it follows: always one on the same page. */
type GoalStep = { after: string; step: TourStep }

/**
 * What each goal adds to explain itself. Improving one's logic is the plain tour; competitive and
 * interview prep each change what the user sees, and the interview date changes their schedule.
 */
function goalSteps(profile: PracticeProfile): GoalStep[] {
  if (profile.goal === 'competitive') {
    return [
      {
        after: 'curve',
        step: {
          id: 'goal-competitive-progress',
          routeName: 'dashboard',
          target: 'goal-card',
          demo: 'curve',
          title: 'Tu meta se llena patrón por patrón.',
          body: 'Cuenta si tu memoria dura al menos 1 semana.',
        },
      },

      {
        after: 'catalogue',
        step: {
          id: 'goal-competitive-patterns',
          routeName: 'patterns',
          target: 'patterns-scope',
          title: profile.target_tier
            ? 'Ves los patrones hasta el tier de tu meta.'
            : 'Ves los patrones para competir.',
          body: 'Los demás siguen en «Todo el catálogo».',
        },
      },
      {
        after: 'roadmap',
        step: {
          id: 'goal-competitive-rating',
          routeName: 'account',
          target: 'practice-profile',
          // The tour would otherwise close on a settings page; the user goes back to their summary.
          finishRoute: 'dashboard',
          title: 'Aquí actualizas tu rating cuando suba.',
          body: 'Toca «Editar perfil» y escribe el nuevo.',
        },
      },
    ]
  }

  if (profile.goal === 'interview') {
    const hasDate = upcomingInterview(profile) !== null

    return [
      {
        after: 'catalogue',
        step: {
          id: 'goal-interview-patterns',
          routeName: 'patterns',
          target: 'patterns-scope',
          title: 'Ves los patrones que piden en entrevistas.',
          body: 'Los demás siguen en «Todo el catálogo».',
        },
      },
      {
        after: 'schedule',
        step: {
          id: 'goal-interview-schedule',
          routeName: 'schedule',
          target: 'schedule-calendar',
          demo: 'schedule',
          title: hasDate
            ? 'Tus repasos caen antes de tu entrevista.'
            : '¿Tienes entrevista? Agrega su fecha.',
          body: hasDate
            ? 'Corex los reparte en la semana previa.'
            : 'Hazlo en Mi cuenta y tus repasos caerán antes.',
        },
      },
    ]
  }

  return []
}

/** The tour for this user: the base steps, with the ones their goal adds right after their anchor. */
export function tourSteps(profile: PracticeProfile | null): TourStep[] {
  const steps = [...ONBOARDING_STEPS]

  for (const { after, step } of profile ? goalSteps(profile) : []) {
    steps.splice(steps.findIndex((item) => item.id === after) + 1, 0, step)
  }

  return steps
}
