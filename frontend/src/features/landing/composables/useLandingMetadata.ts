import { onMounted, onBeforeUnmount } from 'vue';

export function useLandingMetadata() {
  let previousTitle = '';
  let description: HTMLMetaElement | null = null;
  let previousDescription: string | null = null;
  let created = false;
  onMounted(() => {
    previousTitle = document.title;
    document.title = 'Corex — La guía de tu conocimiento en algoritmos';
    description = document.querySelector<HTMLMetaElement>('meta[name="description"]');
    previousDescription = description?.getAttribute('content') ?? null;
    if (!description) {
      description = document.createElement('meta');
      description.name = 'description';
      document.head.append(description);
      created = true;
    }
    description.content =
      'Registra cómo te fue en cada problema y consulta qué patrones dominas, cuáles se te olvidan y cuándo repasarlos.';
  });
  onBeforeUnmount(() => {
    document.title = previousTitle;
    if (created) description?.remove();
    else if (previousDescription !== null)
      description?.setAttribute('content', previousDescription);
    else description?.removeAttribute('content');
  });
}
