import { DESIRED_RETENTION, STRENGTH_LABEL } from '@/shared/utils/memory';

export const heroTitle = 'Entrena tu\nmemoria, no\nsolo tu código.';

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
    eyebrow: 'El problema no es aprender',
    title: 'Resolver\nno basta.',
    description:
      'Hoy lo entiendes. Unas semanas después, la idea se escapa. Practicar más no siempre significa recordar mejor.',
    footnote: 'Tu memoria cambia. Tu práctica también debería.',
    chartLabel: 'Sin repaso',
    chartBadge: 'Curva ilustrativa',
  },
  {
    id: 'review',
    number: '02',
    eyebrow: 'Es volver en el momento adecuado',
    title: 'Un repaso.\nOtra trayectoria.',
    description:
      'Corex usa FSRS para estimar cómo evoluciona tu recuerdo y programar el próximo repaso de cada patrón.',
    footnote: 'Un calendario que se adapta a lo que recuerdas.',
    chartLabel: 'Con un repaso',
    chartBadge: 'Curva ilustrativa',
  },
  {
    id: 'retained',
    number: '03',
    eyebrow: 'Y construir sobre lo que ya sabes',
    title: 'Menos empezar\ndesde cero.',
    description:
      'Reconoce la idea detrás del problema. Conecta patrones, sigue tu progreso y fortalece lo aprendido, sesión a sesión.',
    footnote: 'El problema cambia. El patrón permanece.',
    chartLabel: 'Patrones conectados',
    chartBadge: 'Ejemplo ilustrativo',
  },
];

/** Recall level at which FSRS schedules the next review, as shown to the reader. */
// A no-break space keeps the number and its % on one line.
export const fsrsTarget = `${Math.round(DESIRED_RETENTION * 100)}\u00a0%`;

export const fsrsTitle = 'El algoritmo\ndetrás de tus repasos.';

export const fsrsConcepts = [
  {
    symbol: 'R',
    name: 'Recuerdo',
    text: 'La probabilidad de que hoy recuerdes el patrón. Baja con el tiempo.',
  },
  {
    symbol: 'S',
    name: 'Estabilidad',
    text: `Los días que tarda tu recuerdo en bajar al ${fsrsTarget}. Crece con cada repaso que te sale.`,
  },
  {
    symbol: 'D',
    name: 'Dificultad',
    text: 'Qué tanto te cuesta el patrón. Sube si fallas o necesitas pista.',
  },
] as const;

export const workflowTitle = 'Tu práctica.\nCon una nueva perspectiva.';

export const workflowSteps = [
  {
    number: '01',
    view: 'challenge',
    title: 'Resuelve a tu manera.',
    description:
      'Elige un problema y resuélvelo en LeetCode o en tu entorno habitual. Corex acompaña tu práctica.',
  },
  {
    number: '02',
    view: 'report',
    title: 'Cuéntanos cómo te fue.',
    description:
      'Registra el patrón y tu resultado: fallido, con pista, resuelto o fácil. Cada intento aporta contexto.',
  },
  {
    number: '03',
    view: 'roadmap',
    title: 'Vuelve con intención.',
    description:
      'Consulta tus próximos repasos y el roadmap. Tu memoria por patrón da sentido a la siguiente sesión.',
  },
] as const;

export const roadmapSample = [
  { name: 'Binary Search', status: STRENGTH_LABEL.growing, practiced: true },
  { name: 'Two Pointers', status: STRENGTH_LABEL.solid, practiced: true },
  { name: 'Sliding Window', status: 'Por practicar', practiced: false },
] as const;

export const questionsTitle = 'Antes de\nempezar.';

export const questions = [
  {
    question: '¿Dónde resuelvo los problemas?',
    answer:
      'En LeetCode o en el entorno que prefieras. Corex no ejecuta soluciones ni incluye un editor: aquí eliges qué practicar, registras el resultado y organizas tus repasos.',
  },
  {
    question: '¿Corex recuerda problemas o patrones?',
    answer:
      'Tu progreso se organiza por patrón, como Two Pointers o Binary Search. Un problema puede estar asociado a varios patrones; al registrar un intento eliges cuál practicaste.',
  },
  {
    question: '¿Cómo decide cuándo debo repasar?',
    answer:
      'FSRS utiliza tu historial y el resultado que registras para calcular la próxima fecha de repaso. Los intervalos se adaptan: no es un calendario fijo ni una garantía de recuerdo.',
  },
  {
    question: '¿Qué pasa si fallo o necesito una pista?',
    answer:
      'También cuenta como práctica. Registra «Fallido» o «Con pista» para que Corex pueda ajustar el próximo repaso cuando corresponda actualizar tu memoria.',
  },
] as const;

const closingLead = 'Tu próxima sesión empieza con lo que';
const closingAccent = 'ya aprendiste.';

export const closingWords = [
  ...closingLead.split(' ').map((text) => ({ text, accent: false })),
  ...closingAccent.split(' ').map((text) => ({ text, accent: true })),
];
