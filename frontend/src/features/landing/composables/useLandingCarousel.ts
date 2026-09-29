import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';

// Native scroll-snap strip of slides (`[data-step]`). Only acts while the strip actually overflows,
// so the same markup stays a plain list where the layout shows every slide at once.
export function useLandingCarousel(track: Ref<HTMLElement | null>) {
  const scrollable = ref(false);
  const active = ref(0);
  let frame = 0;
  let observer: ResizeObserver | undefined;

  const slides = () => Array.from(track.value?.querySelectorAll<HTMLElement>('[data-step]') ?? []);
  const reducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

  function update() {
    frame = 0;
    const element = track.value;
    if (!element) return;
    scrollable.value = element.scrollWidth > element.clientWidth + 1;
    const recede = scrollable.value && !reducedMotion();
    const bounds = element.getBoundingClientRect();
    const center = bounds.left + bounds.width / 2;
    let nearest = 0;
    let nearestDistance = Number.POSITIVE_INFINITY;
    slides().forEach((slide, index) => {
      const box = slide.getBoundingClientRect();
      const offset = box.left + box.width / 2 - center;
      if (Math.abs(offset) < nearestDistance) {
        nearestDistance = Math.abs(offset);
        nearest = index;
      }
      // Neighbours recede as they leave the centre; the centred slide is untouched.
      const away = box.width ? Math.min(1, Math.abs(offset) / box.width) : 0;
      slide.style.scale = recede ? String(1 - 0.04 * away) : '';
      slide.style.opacity = recede ? String(1 - 0.8 * away) : '';
    });
    active.value = nearest;
  }

  function schedule() {
    if (!frame) frame = requestAnimationFrame(update);
  }

  function go(index: number) {
    const element = track.value;
    const slide = slides()[index];
    if (!element || !slide) return;
    element.scrollTo({
      left: slide.offsetLeft - (element.clientWidth - slide.clientWidth) / 2,
      behavior: reducedMotion() ? 'auto' : 'smooth',
    });
  }

  onMounted(() => {
    const element = track.value;
    if (!element) return;
    element.addEventListener('scroll', schedule, { passive: true });
    if (typeof ResizeObserver !== 'undefined') {
      observer = new ResizeObserver(schedule);
      observer.observe(element);
    }
    update();
  });
  onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    track.value?.removeEventListener('scroll', schedule);
    observer?.disconnect();
    slides().forEach((slide) => {
      slide.style.scale = '';
      slide.style.opacity = '';
    });
  });

  return { scrollable, active, go };
}
