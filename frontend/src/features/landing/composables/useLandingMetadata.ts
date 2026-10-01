import { onMounted, onBeforeUnmount } from 'vue';

export function useLandingMetadata() {
  let previousTitle = '';
  let description: HTMLMetaElement | null = null;
  let previousDescription: string | null = null;
  let created = false;
  onMounted(() => {
    previousTitle = document.title;
    document.title = 'Corex — Entrena tu memoria, no solo tu código';
    description = document.querySelector<HTMLMetaElement>('meta[name="description"]');
    previousDescription = description?.getAttribute('content') ?? null;
    if (!description) {
      description = document.createElement('meta');
      description.name = 'description';
      document.head.append(description);
      created = true;
    }
    description.content =
      'Practica algoritmos, registra tu resultado y repasa cada patrón cuando tu memoria lo necesita. Corex organiza tus repasos con FSRS.';
  });
  onBeforeUnmount(() => {
    document.title = previousTitle;
    if (created) description?.remove();
    else if (previousDescription !== null)
      description?.setAttribute('content', previousDescription);
    else description?.removeAttribute('content');
  });
}
