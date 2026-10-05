import { STRENGTH_LABEL } from '@/shared/utils/memory';

export const heroTitle = 'Lo que\nresolviste,\nno lo olvides.';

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
    description: 'Hoy entiendes la solución. En unas semanas, la idea se escapa.',
    footnote: 'Tu memoria cambia. Tu práctica también debería.',
    chartLabel: 'Sin repaso',
    chartBadge: 'Curva ilustrativa',
  },
  {
    id: 'review',
    number: '02',
    eyebrow: 'Es volver a tiempo',
    title: 'Un repaso.\nOtra trayectoria.',
    description: 'Corex estima cómo cae tu recuerdo de cada patrón y te avisa cuándo repasarlo.',
    footnote: 'Un calendario que se adapta a lo que recuerdas.',
    chartLabel: 'Con un repaso',
    chartBadge: 'Curva ilustrativa',
  },
  {
    id: 'retained',
    number: '03',
    eyebrow: 'Y saber dónde estás',
    title: 'Menos empezar\ndesde cero.',
    description: 'Ves qué patrones dominas y cuáles se debilitan. Cada sesión parte de ahí.',
    footnote: 'El problema cambia. El patrón permanece.',
    chartLabel: 'Patrones conectados',
    chartBadge: 'Ejemplo ilustrativo',
  },
];

export const workflowTitle = 'Así organizas\ntu práctica.';

export const workflowSteps = [
  {
    number: '01',
    view: 'challenge',
    title: 'Resuelve un problema.',
    description: 'En LeetCode, Codeforces o donde practiques siempre.',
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
    title: 'Consulta qué repasar.',
    description: 'Corex calcula la próxima fecha de repaso de cada patrón según tus resultados.',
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
      'La guía de tu conocimiento en algoritmos. Registras cómo te fue en cada problema y Corex te muestra qué patrones dominas, cuáles se te están olvidando y cuándo repasarlos.',
  },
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
    id: 'fsrs',
    question: '¿Cómo calcula Corex mis repasos?',
    answer:
      'Con FSRS, un algoritmo de repaso espaciado: a partir de tus resultados estima cuándo repasar cada patrón. Son estimaciones, no una garantía de recuerdo.',
  },
  {
    question: '¿Qué pasa si fallo o necesito una pista?',
    answer:
      'También cuenta como práctica. Registra «Fallido» o «Con pista» para que Corex pueda ajustar el próximo repaso cuando corresponda actualizar tu memoria.',
  },
  {
    question: '¿Me sirve si estoy empezando?',
    answer:
      'Sí, pero Corex no enseña los temas: eso lo haces en tus cursos o plataformas. Aquí registras lo que practicas y ves qué repasar.',
  },
  {
    question: '¿Qué aporta si ya resuelvo problemas avanzados?',
    answer:
      'Una vista clara de qué patrones dominas y cuáles llevas tiempo sin practicar, con repasos según tus resultados.',
  },
] as const;

const closingLead = 'Mantén vivo';
const closingAccent = 'lo que ya sabes.';

export const closingWords = [
  ...closingLead.split(' ').map((text) => ({ text, accent: false })),
  ...closingAccent.split(' ').map((text) => ({ text, accent: true })),
];
