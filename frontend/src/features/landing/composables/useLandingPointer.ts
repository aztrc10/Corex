import { nextTick, onBeforeUnmount, onMounted, type Ref } from 'vue';
import { gsap } from '@/features/landing/utils/motion';

const clamp = (value: number) => Math.min(1.2, Math.max(-0.2, value));

// Fine pointers only: panels tilt toward the cursor and light their border where it points
// (`--mx/--my`, read by the preview's border in CSS); primary actions lean toward the cursor.
export function useLandingPointer(root: Ref<HTMLElement | null>) {
  let media: gsap.MatchMedia | undefined;
  let disposed = false;

  onMounted(async () => {
    await nextTick();
    const element = root.value;
    if (disposed || !element) return;
    media = gsap.matchMedia();
    media.add(
      '(min-width: 900px) and (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)',
      () => {
        const cleanups: (() => void)[] = [];
        const listen = (target: EventTarget, type: string, handler: (event: PointerEvent) => void) => {
          const listener = handler as EventListener;
          target.addEventListener(type, listener, { passive: true });
          cleanups.push(() => target.removeEventListener(type, listener));
        };
        // Rects are cached between scrolls; nothing is measured on every pointer frame.
        const rects = new Map<Element, DOMRect>();
        const measure = (target: Element) => {
          let rect = rects.get(target);
          if (!rect) rects.set(target, (rect = target.getBoundingClientRect()));
          return rect;
        };
        listen(window, 'scroll', () => rects.clear());

        const tilt = (targets: HTMLElement[], area: HTMLElement | null, max: number) => {
          const reference = targets[0];
          if (!area || !reference) return;
          const options = { duration: 0.7, ease: 'power3' };
          const turns = targets.map((target) => ({
            x: gsap.quickTo(target, 'rotationX', options),
            y: gsap.quickTo(target, 'rotationY', options),
          }));
          listen(area, 'pointermove', (event) => {
            if (event.pointerType === 'touch') return;
            const rect = measure(reference);
            const x = clamp((event.clientX - rect.left) / rect.width);
            const y = clamp((event.clientY - rect.top) / rect.height);
            turns.forEach((turn) => {
              turn.y((x - 0.5) * max * 2);
              turn.x(-(y - 0.5) * max * 2);
            });
            targets.forEach((target) => {
              target.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`);
              target.style.setProperty('--my', `${(y * 100).toFixed(1)}%`);
            });
          });
          listen(area, 'pointerleave', () => {
            rects.delete(reference);
            turns.forEach((turn) => {
              turn.x(0);
              turn.y(0);
            });
          });
          cleanups.push(() =>
            targets.forEach((target) => {
              target.style.removeProperty('--mx');
              target.style.removeProperty('--my');
            }),
          );
        };
        const all = (selector: string) => Array.from(element.querySelectorAll<HTMLElement>(selector));
        tilt(all('[data-hero] [data-tilt]'), element.querySelector('[data-hero]'), 4);
        tilt(all('[data-step-card]'), element.querySelector('[data-workflow]'), 9);

        all('[data-magnetic]').forEach((target) => {
          const options = { duration: 0.5, ease: 'power3' };
          const moveX = gsap.quickTo(target, 'x', options);
          const moveY = gsap.quickTo(target, 'y', options);
          listen(target, 'pointermove', (event) => {
            // Measured from the resting position, so the pull does not feed back into itself.
            const rect = target.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2 - Number(gsap.getProperty(target, 'x'));
            const centerY = rect.top + rect.height / 2 - Number(gsap.getProperty(target, 'y'));
            moveX((event.clientX - centerX) * 0.28);
            moveY((event.clientY - centerY) * 0.4);
          });
          listen(target, 'pointerleave', () => {
            moveX(0);
            moveY(0);
          });
        });
        return () => cleanups.forEach((cleanup) => cleanup());
      },
      element,
    );
  });
  onBeforeUnmount(() => {
    disposed = true;
    media?.revert();
  });
}
