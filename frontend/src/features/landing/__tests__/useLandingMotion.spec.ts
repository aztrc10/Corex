import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, provide, ref } from 'vue';
import { createPinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import LandingNavigation from '@/features/landing/components/LandingNavigation.vue';
import LandingHero from '@/features/landing/components/LandingHero.vue';
import LandingAudiences from '@/features/landing/components/LandingAudiences.vue';
import MemoryStory from '@/features/landing/components/MemoryStory.vue';
import ProductStory from '@/features/landing/components/ProductStory.vue';
import LandingClosing from '@/features/landing/components/LandingClosing.vue';
import { useLandingPointer } from '@/features/landing/composables/useLandingPointer';
import {
  landingStepsKey,
  useLandingMotion,
  type LandingSteps,
} from '@/features/landing/composables/useLandingMotion';

vi.hoisted(() => {
  window.matchMedia = ((media: string) => ({
    media,
    matches: false,
    onchange: null,
    addListener: () => {},
    removeListener: () => {},
    addEventListener: () => {},
    removeEventListener: () => {},
    dispatchEvent: () => false,
  })) as typeof window.matchMedia;
});

enableAutoUnmount(afterEach);
let desktop = true;
let reduced = false;
let touch = false;
let shortViewport = false;
const queries = new Set<{ refresh: () => void }>();

function matches(query: string) {
  if (query === 'all') return true;
  if (query.includes('min-height: 700px') && shortViewport) return false;
  if (query.includes('hover: hover')) return desktop && !touch && !reduced;
  if (query.includes('prefers-reduced-motion: reduce')) return reduced;
  if (query.includes('min-width: 900px')) return desktop;
  if (query.includes('max-width: 899px')) return !desktop;
  return false;
}

beforeEach(() => {
  desktop = true;
  reduced = false;
  touch = false;
  shortViewport = false;
  queries.clear();
  vi.stubGlobal('matchMedia', (query: string) => {
    const listeners = new Set<(event: { matches: boolean }) => void>();
    const media = {
      media: query,
      matches: matches(query),
      onchange: null,
      addListener: (listener: (event: { matches: boolean }) => void) => listeners.add(listener),
      removeListener: (listener: (event: { matches: boolean }) => void) =>
        listeners.delete(listener),
      addEventListener: (_event: string, listener: (event: { matches: boolean }) => void) =>
        listeners.add(listener),
      removeEventListener: (_event: string, listener: (event: { matches: boolean }) => void) =>
        listeners.delete(listener),
      dispatchEvent: () => true,
      refresh() {
        const next = matches(query);
        if (media.matches === next) return;
        media.matches = next;
        listeners.forEach((listener) => listener({ matches: next }));
      },
    };
    queries.add(media);
    return media;
  });
  vi.spyOn(window, 'scrollTo').mockImplementation(() => {});
  vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(null);
  vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function (
    this: HTMLElement,
  ) {
    // Everything below the hero starts out of view, so reveals are armed rather than skipped.
    const top = this.closest('[data-hero]') ? 0 : 1500;
    return {
      top,
      bottom: top + 500,
      left: 0,
      right: 900,
      x: 0,
      y: top,
      width: 900,
      height: 500,
      toJSON: () => ({}),
    };
  });
});
afterEach(() => {
  gsap.ticker.sleep();
  vi.restoreAllMocks();
  vi.unstubAllGlobals();
  document.body.replaceChildren();
});

let steps: LandingSteps;
const Host = defineComponent({
  components: {
    LandingNavigation,
    LandingHero,
    LandingAudiences,
    MemoryStory,
    ProductStory,
    LandingClosing,
  },
  setup() {
    const root = ref<HTMLElement | null>(null);
    const motion = useLandingMotion(root);
    steps = motion.steps;
    provide(landingStepsKey, motion.steps);
    useLandingPointer(root);
    return { root };
  },
  template: `<div ref="root" class="landing"><LandingNavigation /><main>
    <LandingHero /><LandingAudiences /><MemoryStory /><ProductStory /><LandingClosing /></main></div>`,
});

function render(attachTo: Element = document.body) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      'landing',
      'login',
      'register',
      'dashboard',
      'admin.dashboard',
      'privacy',
      'terms',
    ].map((name) => ({
      path: name === 'landing' ? '/' : `/${name}`,
      name,
      component: { template: '<div />' },
    })),
  });
  return mount(Host, { attachTo, global: { plugins: [createPinia(), router] } });
}

async function changeMedia() {
  // GSAP coalesces media events occurring within the same millisecond.
  await new Promise((resolve) => setTimeout(resolve, 5));
  queries.forEach((query) => query.refresh());
  await flushPromises();
}

const motionFlag = () => document.querySelector<HTMLElement>('.landing')?.dataset.motion;
const pins = () => ScrollTrigger.getAll().filter((trigger) => trigger.pin);

describe('landing motion lifecycle', () => {
  it('pins the three desktop scenes and removes only its own animations on exit', async () => {
    const unrelated = ScrollTrigger.create({ trigger: document.body });
    for (let i = 0; i < 2; i++) {
      const wrapper = render();
      await flushPromises();
      expect(motionFlag()).toBe('cinematic');
      expect(pins()).toHaveLength(3);
      const hero = wrapper.get<HTMLElement>('[data-hero]').element;
      const removeListener = vi.spyOn(hero, 'removeEventListener');
      wrapper.unmount();
      expect(removeListener).toHaveBeenCalledWith('pointermove', expect.any(Function));
      expect(removeListener).toHaveBeenCalledWith('pointerleave', expect.any(Function));
      expect(ScrollTrigger.getAll()).toEqual([unrelated]);
    }
    unrelated.kill();
  });

  it('keeps chapters in the accessibility tree while the pinned method hides them', async () => {
    const wrapper = render();
    await flushPromises();
    const [first, second] = wrapper.findAll<HTMLElement>('[data-chapter]').map((c) => c.element);
    expect(first!.style.opacity).not.toBe('0');
    expect(second!.style.opacity).toBe('0');
    expect(second!.style.visibility).toBe('');
  });

  it('drops the pins on phones and restores the static page when motion is reduced', async () => {
    const wrapper = render();
    await flushPromises();
    const second = wrapper.findAll<HTMLElement>('[data-chapter]')[1]!.element;
    const title = wrapper.get<HTMLElement>('#workflow-title [data-line]').element;
    expect(title.style.transform).not.toBe('');

    desktop = false;
    await changeMedia();
    expect(motionFlag()).toBe('flow');
    expect(pins()).toHaveLength(0);
    expect(second.style.opacity).toBe('');

    reduced = true;
    await changeMedia();
    expect(motionFlag()).toBeUndefined();
    expect(ScrollTrigger.getAll()).toHaveLength(0);
    expect(title.style.transform).toBe('');
    expect(document.querySelector('.pin-spacer')).toBeNull();
  });

  it.each(['touch tablet', 'short desktop'])(
    'uses flow layout on a wide %s and cleans up pins when resized',
    async (viewport) => {
      const wrapper = render();
      await flushPromises();
      expect(pins()).toHaveLength(3);
      if (viewport === 'touch tablet') touch = true;
      else shortViewport = true;
      await changeMedia();
      expect(motionFlag()).toBe('flow');
      expect(pins()).toHaveLength(0);
      expect(document.querySelector('.pin-spacer')).toBeNull();
      expect(wrapper.findAll<HTMLElement>('[data-chapter]')[1]!.element.style.opacity).toBe('');
      expect(steps.seek(1)).toBe(false);
      touch = false;
      shortViewport = false;
      await changeMedia();
      expect(motionFlag()).toBe('cinematic');
      expect(pins()).toHaveLength(3);
    },
  );

  it('draws the audience rows in on desktop and phones, and leaves them static with reduced motion', async () => {
    const wrapper = render();
    await flushPromises();
    const row = wrapper.get<HTMLElement>('[data-row]').element;
    const item = wrapper.get<HTMLElement>('[data-row-item]').element;
    const intro = wrapper.get<HTMLElement>('#para-quien [data-fade-up]').element;
    expect(row.style.getPropertyValue('--row-line')).toBe('0');
    expect(item.style.opacity).toBe('0');
    expect(intro.style.opacity).toBe('0');

    desktop = false;
    await changeMedia();
    expect(row.style.getPropertyValue('--row-line')).toBe('0');
    expect(item.style.opacity).toBe('0');

    reduced = true;
    await changeMedia();
    expect(row.style.getPropertyValue('--row-line')).toBe('');
    expect(item.style.opacity).toBe('');
    expect(intro.style.opacity).toBe('');
  });

  it('keeps all content static when reduced motion is enabled before mounting', async () => {
    reduced = true;
    const wrapper = render();
    await flushPromises();
    expect(motionFlag()).toBeUndefined();
    expect(ScrollTrigger.getAll()).toHaveLength(0);
    expect(wrapper.get<HTMLElement>('[data-hero-fade]').element.style.opacity).toBe('');
    expect(steps.seek(1)).toBe(false);
    expect(steps.active.value).toBeNull();
  });

  it('keeps a prerendered hero in place: cinematic from the first frame and no entrance', async () => {
    const app = document.createElement('div');
    app.id = 'app';
    app.dataset.prerendered = '';
    document.body.append(app);
    const wrapper = render(app);
    expect(motionFlag()).toBe('cinematic');
    await flushPromises();
    expect(wrapper.get<HTMLElement>('[data-hero-fade]').element.style.opacity).toBe('');
  });

  it('plays the entrance when the landing opens from another screen', async () => {
    const wrapper = render();
    expect(motionFlag()).toBeUndefined();
    await flushPromises();
    expect(wrapper.get<HTMLElement>('[data-hero-fade]').element.style.opacity).toBe('0');
  });

  it('seeks a workflow step inside its pinned range on desktop', async () => {
    render();
    await flushPromises();
    expect(steps.active.value).toBe(0);
    vi.mocked(window.scrollTo).mockClear();
    expect(steps.seek(1)).toBe(true);
    expect(window.scrollTo).toHaveBeenCalledWith(
      expect.objectContaining({ behavior: 'smooth', top: expect.any(Number) }),
    );
    expect(steps.seek(7)).toBe(false);
  });
});
