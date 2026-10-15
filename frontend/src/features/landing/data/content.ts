import { STRENGTH_LABEL } from '@/shared/utils/memory';
import type { PracticeGoal } from 'types/practice';

export const heroTitle = 'Lo que\nresolviste,\nno lo olvides.';

/** What a visitor needs to know before signing up, shown under the call to action. */
export const accessNote = 'Gratis · Sin conectar tus cuentas';

export const heroPanel = {
  averageRetention: 87,
  patterns: [
    { name: 'Two Pointers', retention: 0.92 },
    { name: 'Binary Search', retention: 0.74 },
    { name: 'Hash Map', retention: 0.61, desktopOnly: true },
    { name: 'Sliding Window', retention: 0.38 },
  ],
  nextReview: 'Two Pointers',
} as const;

export interface MemoryChapter {
  id: 'forgetting' | 'review' | 'retained';
  number: string;
  eyebrow: string;
  title: string;
  description: string;
  footnote: string;
  /** Names the chart beside the chapter and the live readout while the chapter is on stage. */
  chartLabel: string;
  chartBadge: string;
}

export const memoryChapters: readonly MemoryChapter[] = [
  {
    id: 'forgetting',
    number: '01',
    eyebrow: 'La curva del olvido',
    title: 'Resolver\nno basta.',
    description: 'Hoy entiendes la solución. En unas semanas, se te escapa.',
    footnote: 'Sin repaso, el recuerdo cae.',
    chartLabel: 'Sin repaso',
    chartBadge: 'Curva ilustrativa',
  },
  {
    id: 'review',
    number: '02',
    eyebrow: 'Repaso espaciado',
    title: 'Repasa justo\nantes de olvidar.',
    description: 'Corex estima cómo decae tu recuerdo de cada patrón y te indica cuándo repasarlo.',
    footnote: 'Cada repaso a tiempo hace que el recuerdo dure más.',
    chartLabel: 'Con un repaso',
    chartBadge: 'Curva ilustrativa',
  },
  {
    id: 'retained',
    number: '03',
    eyebrow: 'Progreso por patrón',
    title: 'Deja de empezar\ndesde cero.',
    description: 'Ves qué patrones dominas y cuáles se debilitan. Cada sesión empieza por ahí.',
    footnote: 'El problema cambia. El patrón permanece.',
    chartLabel: 'Patrones conectados',
    chartBadge: 'Ejemplo ilustrativo',
  },
];

export const audiencesTitle = 'Elige para qué\npracticas.';

/** Each goal a visitor can pick at setup; its name and icon come from the setup form itself. */
export const audiences: readonly { goal: PracticeGoal; who: string; points: readonly string[] }[] =
  [
    {
      goal: 'interview',
      who: 'Tienes entrevistas técnicas en puerta.',
      points: [
        'Los patrones que más piden las entrevistas, con problemas de LeetCode.',
        '¿Ya tienes fecha? Tus repasos caen antes de ese día.',
        'Llegas sabiendo qué dominas y qué te falta repasar.',
      ],
    },
    {
      goal: 'competitive',
      who: 'Compites en Codeforces, AtCoder o CSES.',
      points: [
        'De los fundamentos a técnicas de especialista, como flujos y FFT.',
        'Eliges hasta qué tier llegar y ves tu avance hacia esa meta.',
        'Lo que aprendiste hace meses sigue a la mano.',
      ],
    },
    {
      goal: 'general',
      who: 'Estás aprendiendo algoritmos y quieres resolver mejor.',
      points: [
        'Los patrones clásicos, en orden: de fundamentos a avanzado.',
        'A tu ritmo y sin fecha.',
        'Te sirve junto a tu curso, la escuela o lo que estudies por tu cuenta.',
      ],
    },
  ];

export const workflowTitle = 'Así organizas\ntu práctica.';

export const workflowSteps = [
  {
    number: '01',
    view: 'challenge',
    title: 'Elige qué practicar.',
    description:
      'Según tu objetivo y tu nivel, Corex te sugiere un problema de LeetCode, Codeforces, AtCoder o CSES. Lo resuelves allí, como siempre.',
  },
  {
    number: '02',
    view: 'report',
    title: 'Registra cómo te fue.',
    description: 'Elige el patrón y tu resultado: fallido, con pista, resuelto o fácil.',
  },
  {
    number: '03',
    view: 'roadmap',
    title: 'Repasa cuando toque.',
    description: 'Cada patrón tiene su propia fecha de repaso, calculada con tus resultados.',
  },
] as const;

export const roadmapSample = [
  { name: 'Binary Search', status: STRENGTH_LABEL.growing, practiced: true },
  { name: 'Two Pointers', status: STRENGTH_LABEL.solid, practiced: true },
  { name: 'Sliding Window', status: 'Por practicar', practiced: false },
] as const;

export const questionsTitle = 'Antes de\nempezar.';

export const questions: readonly { id?: string; question: string; answer: string }[] = [
  {
    question: '¿Qué es Corex?',
    answer:
      'Un acompañante para tu práctica de algoritmos. Tú resuelves problemas donde siempre; Corex recuerda qué patrones dominas, cuáles se te están olvidando y te dice cuándo repasar cada uno. No enseña los temas: te acompaña mientras practicas.',
  },
  {
    question: '¿Me sirve si estoy empezando?',
    answer:
      'Sí, si ya estás aprendiendo con un curso, un libro o la escuela: elige «Mejorar mi lógica» y empieza por los fundamentos. Corex no tiene clases ni un editor para correr tu código; para aprender un tema desde cero usa tu curso, y Corex se encarga de que no lo olvides.',
  },
  {
    question: '¿Dónde resuelvo los problemas?',
    answer:
      'Donde ya practicas. El catálogo tiene problemas de LeetCode, Codeforces, AtCoder y CSES, y también puedes registrar uno de cualquier otro sitio. No conectas tus cuentas: tú registras cada intento en Corex.',
  },
  {
    question: '¿Corex recuerda problemas o patrones?',
    answer:
      'Tu progreso se organiza por patrón, como Two Pointers o Binary Search. Un problema puede estar asociado a varios patrones; al registrar un intento eliges cuál practicaste.',
  },
  {
    id: 'fsrs',
    question: '¿Cómo calcula Corex mis repasos?',
    answer:
      'Con FSRS, un algoritmo de repaso espaciado: a partir de tus resultados estima cuándo repasar cada patrón. Son estimaciones, no una garantía de recuerdo.',
  },
  {
    question: '¿Qué pasa si fallo o necesito una pista?',
    answer:
      'También cuenta como práctica. Regístralo como «Fallido» o «Con pista»: si fallas un repaso, el patrón vuelve en unas horas; con pista, vuelve antes que si lo hubieras resuelto sin ayuda.',
  },
] as const;

const closingLead = 'No practiques solo para hoy.';
const closingAccent = 'Haz que perdure.';

export const closingWords = [
  ...closingLead.split(' ').map((text) => ({ text, accent: false })),
  ...closingAccent.split(' ').map((text) => ({ text, accent: true })),
];
