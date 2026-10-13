import { onBeforeUnmount, onMounted, watch, type Ref } from 'vue';
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router';
import { ScrollTrigger } from '@/features/landing/utils/motion';

// `settled` resolves once the page has its final height (fonts loaded, pinned sections in place),
// so restoring a position or a deep link lands where the visitor expects.
export function useLandingScroll(root: Ref<HTMLElement | null>, settled: Promise<void>) {
  const route = useRoute();
  const router = useRouter();
  let ready = false;
  let disposed = false;

  function hashTarget(hash: string): HTMLElement | null {
    try {
      const target = document.getElementById(decodeURIComponent(hash.slice(1)));
      return target && root.value?.contains(target) ? target : null;
    } catch {
      return null;
    }
  }

  function scrollTo(target: number | HTMLElement) {
    const top =
      typeof target === 'number'
        ? target
        : target.getBoundingClientRect().top +
          window.scrollY -
          (parseFloat(getComputedStyle(target).scrollMarginTop) || 0);
    window.scrollTo({ top: Math.max(0, top), behavior: 'instant' });
  }

  function visitTarget(target: HTMLElement) {
    if (target instanceof HTMLDetailsElement && !target.open) {
      target.open = true;
      ScrollTrigger.refresh();
    }
    scrollTo(target);
    if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
  }

  function navigateSection(event: MouseEvent) {
    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      event.altKey ||
      !(event.target instanceof Element)
    )
      return;
    const anchor = event.target.closest<HTMLAnchorElement>('a[href^="#"]');
    const hash = anchor?.getAttribute('href');
    if (!hash) return;
    const target = hashTarget(hash);
    if (!target) return;
    event.preventDefault();
    if (hash === route.hash) visitTarget(target);
    else void router.replace({ hash });
  }

  watch(
    () => route.hash,
    (hash) => {
      if (!ready) return;
      const target = hashTarget(hash);
      if (target) visitTarget(target);
    },
  );

  onMounted(async () => {
    const savedPosition: unknown = window.history.state?.landingScrollY;
    await settled;
    if (disposed) return;
    ready = true;
    if (typeof savedPosition === 'number' && Number.isFinite(savedPosition))
      scrollTo(savedPosition);
    else {
      const target = hashTarget(route.hash);
      if (target) visitTarget(target);
      else scrollTo(0);
    }
  });
  onBeforeRouteLeave(() => {
    window.history.replaceState({ ...window.history.state, landingScrollY: window.scrollY }, '');
  });
  onBeforeUnmount(() => {
    disposed = true;
  });

  return { navigateSection };
}
