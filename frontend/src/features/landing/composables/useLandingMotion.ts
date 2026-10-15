import {
  nextTick,
  onBeforeUnmount,
  onMounted,
  readonly,
  ref,
  type InjectionKey,
  type Ref,
} from 'vue';
import { gsap, landingEase, ScrollTrigger } from '@/features/landing/utils/motion';
import { CINEMATIC_QUERY, prefersCinematic } from '@/features/landing/utils/cinematic';
import { retentionAt } from '@/features/landing/utils/memoryCurve';

export interface LandingSteps {
  /** Step on screen during the pinned workflow; `null` whenever that sequence is not running. */
  active: Readonly<Ref<number | null>>;
  /** Scrolls the pinned workflow to a step; `false` when there is no sequence to scroll. */
  seek: (index: number) => boolean;
}
export const landingStepsKey: InjectionKey<LandingSteps> = Symbol('landing-steps');

/** Where each workflow step sits inside its pinned scroll range. */
const STEP_STOPS = [0.1, 0.5, 0.92];

interface Scene {
  element: HTMLElement;
  desktop: boolean;
  q: <T extends Element = HTMLElement>(selector: string) => T | null;
  qa: <T extends Element = HTMLElement>(selector: string) => T[];
}

const clamp = (value: number) => Math.min(1, Math.max(0, value));

// Strokes use `pathLength="1"`, so their dash offset lives between 0 and 1. GSAP rounds pixel
// values by default, which would make every stroke jump from hidden to drawn.
const unrounded = { autoRound: false } as const;

// The static layout is complete on its own. Motion marks the root with `data-motion="cinematic"`,
// which switches the CSS to the pinned layout, and removes it on revert, so reduced motion, a
// narrow or touch viewport, or leaving the page, all fall back to readable content with no inline styles.
export function useLandingMotion(root: Ref<HTMLElement | null>) {
  let media: gsap.MatchMedia | undefined;
  let disposed = false;
  // A prerendered landing is already on screen when the app mounts: replaying the entrance would
  // hide the hero and bring it back. Read now, before main.ts drops the mark after mounting.
  const prerendered =
    !import.meta.env.SSR && Boolean(document.getElementById('app')?.hasAttribute('data-prerendered'));
  let entered = prerendered;
  let workflow: ScrollTrigger | undefined;
  const revealed = new WeakSet<Element>();
  const activeStep = ref<number | null>(null);
  let markReady!: () => void;
  const ready = new Promise<void>((resolve) => {
    markReady = resolve;
  });

  function seek(index: number): boolean {
    const stop = STEP_STOPS[index];
    if (!workflow || stop === undefined) return false;
    window.scrollTo({
      top: workflow.start + (workflow.end - workflow.start) * stop,
      behavior: 'smooth',
    });
    return true;
  }

  function buildEntrance({ desktop, q, qa }: Scene) {
    if (entered || window.scrollY >= 80) return;
    gsap.from(qa('[data-hero] [data-line]'), {
      yPercent: 115,
      duration: 1.2,
      ease: landingEase,
      stagger: 0.09,
      delay: 0.15,
      clearProps: 'transform',
    });
    gsap.from(qa('[data-hero-fade]'), {
      y: 18,
      opacity: 0,
      duration: 1,
      ease: landingEase,
      stagger: 0.08,
      delay: 0.5,
      clearProps: 'transform,opacity',
    });
    const stage = q('[data-hero-stage]');
    if (desktop && stage)
      gsap.from(stage, {
        opacity: 0,
        duration: 1.4,
        ease: 'power2.out',
        delay: 0.6,
        clearProps: 'opacity',
      });
  }

  function buildHero({ desktop, q, qa }: Scene) {
    const hero = q('[data-hero]');
    const card = q('[data-hero-card]');
    if (!hero || !card) return;
    const chart = q('[data-hero-chart]');
    const meters = qa('[data-hero] [data-meter] > span');
    const field = q('[data-hero] [data-field]');
    const content = q('[data-hero-content]');
    const glow = q('[data-hero-glow]');
    const fill = (timeline: gsap.core.Timeline, at: number) => {
      if (chart)
        timeline.fromTo(
          chart,
          { strokeDasharray: 1, strokeDashoffset: 1 },
          { strokeDashoffset: 0, duration: 0.35 },
          at,
        );
      if (meters.length)
        timeline.fromTo(
          meters,
          { scaleX: 0 },
          { scaleX: 1, duration: 0.3, stagger: 0.05, ease: 'power2.out' },
          at + 0.02,
        );
    };

    if (!desktop) {
      // Flow layout: no pin; the panel straightens as it scrolls in and is complete once fully shown.
      const timeline = gsap.timeline({
        defaults: { ease: 'none', ...unrounded },
        scrollTrigger: { trigger: card, start: 'top 98%', end: 'bottom bottom', scrub: true },
      });
      timeline.fromTo(
        card,
        { rotateX: 30, scale: 0.92, y: 40, opacity: 0.7 },
        { rotateX: 0, scale: 1, y: 0, opacity: 1, duration: 1 },
        0,
      );
      fill(timeline, 0.4);
      if (field)
        gsap.to(field, {
          opacity: 0.2,
          ease: 'none',
          scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true },
        });
      return;
    }

    // Desktop: the headline recedes while the product panel rises and tilts to face the reader.
    const timeline = gsap.timeline({
      defaults: { ease: 'none', ...unrounded },
      scrollTrigger: {
        trigger: hero,
        start: 'top top',
        end: '+=140%',
        pin: true,
        scrub: true,
        invalidateOnRefresh: true,
      },
    });
    timeline.fromTo(
      card,
      { y: () => window.innerHeight * 0.62, rotateX: 48, scale: 0.82 },
      { y: 0, rotateX: 0, scale: 1, duration: 1 },
      0,
    );
    if (content) timeline.to(content, { y: -160, scale: 0.94, opacity: 0, duration: 0.5 }, 0);
    if (field) timeline.to(field, { opacity: 0.3, duration: 0.8 }, 0);
    if (glow) timeline.to(glow, { opacity: 0.6, scale: 1.25, duration: 1 }, 0);
    fill(timeline, 0.6);
    timeline.to({}, { duration: 0.15 });
  }

  function buildMethod({ desktop, q, qa }: Scene) {
    const section = q('[data-memory]');
    if (!section) return;

    if (!desktop) {
      // Flow layout: each chapter draws its own chart as it scrolls in, finishing by the time the
      // whole chart is on screen, so nothing is left half drawn in view.
      qa('[data-chapter-visual]').forEach((visual) => {
        const strokes = visual.querySelectorAll('[data-curve], [data-cline]');
        const pops = visual.querySelectorAll('[data-marker], [data-cnode]');
        gsap.set(strokes, { ...unrounded, strokeDasharray: 1, strokeDashoffset: 1 });
        gsap.set(pops, { scale: 0, transformOrigin: '50% 50%' });
        gsap
          .timeline({
            defaults: { ease: 'none', ...unrounded },
            scrollTrigger: { trigger: visual, start: 'top 90%', end: 'bottom bottom', scrub: true },
          })
          .to(strokes, { strokeDashoffset: 0, duration: 1, stagger: 0.12 }, 0)
          .to(pops, { scale: 1, duration: 0.3, stagger: 0.08, ease: 'back.out(2)' }, 0.35);
      });
      return;
    }

    // Desktop: one pinned stage plays the three chapters on a single chart.
    const stage = q('[data-memory-stage]');
    const chapters = qa('[data-chapter]');
    const [first, second, third] = chapters;
    const forget = stage?.querySelector('[data-curve="forget"]');
    const review = stage?.querySelector('[data-curve="review"]');
    const marker = stage?.querySelector('[data-marker]');
    const axis = stage?.querySelector('[data-axis]');
    if (!stage || !first || !second || !third || !forget || !review || !marker || !axis) return;
    const rails = qa('[data-rail]');
    const links = Array.from(stage.querySelectorAll('[data-cline]'));
    const nodes = Array.from(stage.querySelectorAll('[data-cnode]'));
    const labels = stage.querySelectorAll('[data-clabel]');
    const readout = createReadout(stage, chapters, nodes.length);

    // Hidden chapters keep only opacity at 0, so they stay in the accessibility tree.
    gsap.set([second, third], { opacity: 0 });
    gsap.set([forget, review, ...links], { ...unrounded, strokeDasharray: 1, strokeDashoffset: 1 });
    gsap.set(nodes, { scale: 0, transformOrigin: '50% 50%' });
    gsap.set(labels, { opacity: 0 });
    gsap.set(marker, { opacity: 0, scale: 0.4, transformOrigin: '50% 50%' });

    const timeline = gsap.timeline({
      defaults: { ease: 'none', ...unrounded },
      scrollTrigger: {
        trigger: section,
        start: 'top top',
        end: '+=300%',
        pin: true,
        scrub: true,
        onUpdate: (self) => readout(self.progress * 3),
      },
    });
    const rail = (index: number) => {
      if (rails[index])
        timeline.fromTo(rails[index], { scaleX: 0 }, { scaleX: 1, duration: 1 }, index);
    };
    const swap = (from: HTMLElement, to: HTMLElement, at: number) => {
      timeline
        .to(
          from.querySelectorAll('[data-line]'),
          { yPercent: -110, duration: 0.2, stagger: 0.03 },
          at,
        )
        .to(
          from.querySelectorAll('[data-chapter-fade]'),
          { opacity: 0, y: -12, duration: 0.15 },
          at,
        )
        .set(to, { opacity: 1 }, at + 0.1)
        .set(from, { opacity: 0 }, at + 0.24)
        .fromTo(
          to.querySelectorAll('[data-line]'),
          { yPercent: 110 },
          { yPercent: 0, duration: 0.25, stagger: 0.04 },
          at + 0.12,
        )
        .fromTo(
          to.querySelectorAll('[data-chapter-fade]'),
          { opacity: 0, y: 14 },
          { opacity: 1, y: 0, duration: 0.2, stagger: 0.03 },
          at + 0.2,
        );
    };

    rail(0);
    timeline.to(forget, { strokeDashoffset: 0, duration: 0.8 }, 0.1);
    swap(first, second, 0.95);
    rail(1);
    timeline
      .to(forget, { opacity: 0.25, duration: 0.2 }, 1.05)
      .to(review, { strokeDashoffset: 0, duration: 0.8 }, 1.1)
      .to(marker, { opacity: 1, scale: 1, duration: 0.12, ease: 'back.out(2)' }, 1.3);
    swap(second, third, 1.95);
    rail(2);
    timeline
      .to([forget, review, marker, axis], { opacity: 0.1, duration: 0.25 }, 2.05)
      .to(nodes, { scale: 1, duration: 0.2, stagger: 0.06, ease: 'back.out(2)' }, 2.15)
      .to(links, { strokeDashoffset: 0, duration: 0.3, stagger: 0.06 }, 2.3)
      .to(labels, { opacity: 1, duration: 0.2, stagger: 0.05 }, 2.35);
    readout((timeline.scrollTrigger?.progress ?? 0) * 3);
  }

  // The number follows the tip of the stroke being drawn; the last chapter counts the patterns.
  function createReadout(stage: Element, chapters: HTMLElement[], patterns: number) {
    const value = stage.querySelector('[data-readout]');
    const unit = stage.querySelector('[data-readout-unit]');
    const label = stage.querySelector('[data-readout-label]');
    const badge = stage.querySelector('[data-readout-badge]');
    let last = '';
    return (units: number) => {
      const chapter = Math.min(2, Math.max(0, Math.floor(units)));
      const number =
        chapter === 0
          ? Math.round(retentionAt('forget', clamp((units - 0.1) / 0.8)) * 100)
          : chapter === 1
            ? Math.round(retentionAt('review', clamp((units - 1.1) / 0.8)) * 100)
            : patterns;
      const suffix = chapter === 2 ? '' : '%';
      const name = chapters[chapter]?.dataset.chartLabel ?? '';
      const key = `${number}${suffix}${name}`;
      if (key === last) return;
      last = key;
      if (value) value.textContent = String(number);
      if (unit) unit.textContent = suffix;
      if (label) label.textContent = name;
      if (badge) badge.textContent = chapters[chapter]?.dataset.chartBadge ?? '';
    };
  }

  function buildWorkflow({ desktop, q, qa }: Scene): ScrollTrigger | undefined {
    const stage = q('[data-workflow]');
    const cards = qa('[data-step-card] > .landing-preview');
    if (!desktop || !stage || cards.length < 3) return undefined;
    const progress = q('[data-steps-fill]');
    const pick = q('[data-workflow] [data-pick]');
    const check = q('[data-workflow] [data-pick-check]');

    gsap.set(cards.slice(1), { opacity: 0 });
    activeStep.value = 0;
    const timeline = gsap.timeline({
      defaults: { ease: 'none', ...unrounded },
      scrollTrigger: {
        trigger: stage,
        start: 'top top',
        end: '+=240%',
        pin: true,
        scrub: true,
        onUpdate: (self) => {
          const units = self.progress * 3;
          activeStep.value = units < 0.95 ? 0 : units < 1.95 ? 1 : 2;
        },
      },
    });
    if (progress) timeline.fromTo(progress, { scaleY: 0 }, { scaleY: 1, duration: 3 }, 0);
    [0, 1].forEach((index) => {
      const at = 0.85 + index;
      timeline
        .to(
          cards[index]!,
          { opacity: 0, yPercent: -8, rotateX: 16, scale: 0.95, duration: 0.3, ease: 'power1.in' },
          at,
        )
        .fromTo(
          cards[index + 1]!,
          { opacity: 0, yPercent: 10, rotateX: -18, scale: 0.95 },
          { opacity: 1, yPercent: 0, rotateX: 0, scale: 1, duration: 0.35, ease: 'power2.out' },
          at + 0.15,
        );
    });
    if (pick) timeline.fromTo(pick, { '--pick': 0 }, { '--pick': 1, duration: 0.2 }, 1.45);
    if (check)
      timeline.fromTo(
        check,
        { opacity: 0, scale: 0.4 },
        { opacity: 1, scale: 1, duration: 0.15, ease: 'back.out(2)' },
        1.5,
      );
    timeline.to({}, { duration: 0.15 }, 2.85);
    return timeline.scrollTrigger;
  }

  function buildReveals({ desktop, qa }: Scene) {
    // Pinned chapters swap their own headings on desktop; everywhere else headings reveal once.
    const headings = [...qa('[data-reveal]'), ...(desktop ? [] : qa('[data-chapter-title]'))];
    const passed = (target: Element) => {
      // Restored positions must not hide content the visitor has already passed.
      if (revealed.has(target)) return true;
      if (target.getBoundingClientRect().top >= window.innerHeight * 0.9) return false;
      revealed.add(target);
      return true;
    };
    headings.forEach((heading) => {
      if (passed(heading)) return;
      gsap.from(heading.querySelectorAll('[data-line]'), {
        yPercent: 115,
        duration: 1.1,
        ease: landingEase,
        stagger: 0.08,
        clearProps: 'transform',
        onStart: () => {
          revealed.add(heading);
        },
        scrollTrigger: { trigger: heading, start: 'top 85%', once: true },
      });
    });
    // A listed row draws its hairline from the left while its content rises into place.
    qa('[data-row]').forEach((row) => {
      if (passed(row)) return;
      gsap
        .timeline({
          onStart: () => {
            revealed.add(row);
          },
          scrollTrigger: { trigger: row, start: 'top 88%', once: true },
        })
        .fromTo(
          row,
          { '--row-line': 0 },
          { '--row-line': 1, duration: 1.1, ease: landingEase, clearProps: '--row-line' },
          0,
        )
        .from(
          row.querySelectorAll('[data-row-item]'),
          {
            y: 16,
            opacity: 0,
            duration: 0.8,
            ease: landingEase,
            stagger: 0.06,
            clearProps: 'transform,opacity',
          },
          0.1,
        );
    });
    // Pinned chapters fade their own text on desktop.
    qa(desktop ? '[data-fade-up]' : '[data-fade-up], [data-chapter-fade]').forEach((target) => {
      if (passed(target)) return;
      gsap.from(target, {
        y: 16,
        opacity: 0,
        duration: 0.8,
        ease: landingEase,
        clearProps: 'transform,opacity',
        onStart: () => {
          revealed.add(target);
        },
        scrollTrigger: { trigger: target, start: 'top 90%', once: true },
      });
    });
  }

  function buildClosing({ desktop, q, qa }: Scene) {
    const section = q('[data-closing]');
    if (!section) return;
    const title = q('[data-closing-title]');
    const words = qa('[data-word]');
    if (title && words.length)
      gsap.fromTo(
        words,
        { opacity: 0.14 },
        {
          opacity: 1,
          stagger: 0.12,
          ease: 'none',
          scrollTrigger: {
            trigger: title,
            start: desktop ? 'top 90%' : 'top 92%',
            end: 'top 45%',
            scrub: true,
          },
        },
      );
    const rings = q('[data-orbit-rings]');
    if (rings)
      gsap.to(rings, {
        rotation: desktop ? 50 : 40,
        svgOrigin: '360 360',
        ease: 'none',
        scrollTrigger: { trigger: section, start: 'top bottom', end: 'bottom top', scrub: true },
      });
    const orbit = q('[data-orbit]');
    if (desktop && orbit)
      gsap.fromTo(
        orbit,
        { scale: 0.85, opacity: 0.2 },
        {
          scale: 1,
          opacity: 0.8,
          ease: 'none',
          scrollTrigger: {
            trigger: section,
            start: 'top bottom',
            end: 'center center',
            scrub: true,
          },
        },
      );
  }

  function buildNav({ desktop, q }: Scene): () => void {
    const nav = q('[data-landing-nav]');
    if (!nav) return () => {};
    let hidden = false;
    const place = (hide: boolean) => {
      if (hide === hidden) return;
      hidden = hide;
      gsap.to(nav, {
        yPercent: hide ? -110 : 0,
        duration: 0.6,
        ease: landingEase,
        overwrite: true,
      });
    };
    ScrollTrigger.create({
      start: 0,
      end: 'max',
      onUpdate: (self) =>
        // Never slide away while keyboard focus is inside the bar.
        place(
          self.scroll() > (desktop ? 240 : 200) &&
            self.direction === 1 &&
            !nav.contains(document.activeElement),
        ),
    });
    const reveal = () => place(false);
    nav.addEventListener('focusin', reveal);
    return () => {
      nav.removeEventListener('focusin', reveal);
      gsap.killTweensOf(nav);
      gsap.set(nav, { clearProps: 'transform' });
    };
  }

  onMounted(async () => {
    // Mounting replaced the prerendered markup, which the first-frame script had already switched
    // to the cinematic layout; keep it while the fonts load so the hero does not jump back.
    if (prerendered && root.value && prefersCinematic()) root.value.dataset.motion = 'cinematic';
    await nextTick();
    await document.fonts?.ready;
    const element = root.value;
    if (!element || disposed) return markReady();
    media = gsap.matchMedia();
    media.add(
      {
        desktop: CINEMATIC_QUERY,
        fallback: 'all',
        reduced: '(prefers-reduced-motion: reduce)',
      },
      (context) => {
        if (context.conditions?.reduced) {
          entered = true;
          return;
        }
        const scene: Scene = {
          element,
          desktop: Boolean(context.conditions?.desktop),
          q: (selector) => element.querySelector(selector),
          qa: (selector) => Array.from(element.querySelectorAll(selector)),
        };
        // The cinematic layout must be in place before any trigger measures it.
        element.dataset.motion = scene.desktop ? 'cinematic' : 'flow';
        buildEntrance(scene);
        entered = true;
        buildHero(scene);
        workflow = buildWorkflow(scene);
        buildMethod(scene);
        buildReveals(scene);
        buildClosing(scene);
        const releaseNav = buildNav(scene);
        return () => {
          releaseNav();
          workflow = undefined;
          activeStep.value = null;
          delete element.dataset.motion;
        };
      },
      element,
    );
    ScrollTrigger.refresh();
    markReady();
  });
  onBeforeUnmount(() => {
    disposed = true;
    media?.revert();
    markReady();
  });

  return { ready, steps: { active: readonly(activeStep), seek } satisfies LandingSteps };
}
