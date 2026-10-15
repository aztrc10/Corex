import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import ProductPreview from '@/features/landing/components/ProductPreview.vue';
import ProductStory from '@/features/landing/components/ProductStory.vue';
import LandingQuestions from '@/features/landing/components/LandingQuestions.vue';
import LandingAudiences from '@/features/landing/components/LandingAudiences.vue';
import { landingStepsKey } from '@/features/landing/composables/useLandingMotion';
import { ref } from 'vue';

// GSAP registers ScrollTrigger on import, which needs matchMedia; jsdom has none.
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
afterEach(() => {
  vi.restoreAllMocks();
  document.body.replaceChildren();
});

describe('product preview', () => {
  it('names each view as an illustrative example', () => {
    for (const view of ['panel', 'challenge', 'report', 'roadmap'] as const) {
      const wrapper = mount(ProductPreview, { props: { view } });
      expect(wrapper.get('figure > figcaption').text()).toContain('Ejemplo ilustrativo');
    }
  });

  it('renders full meters that the landing motion drives itself', () => {
    const wrapper = mount(ProductPreview, { props: { view: 'panel' } });
    const meters = wrapper.findAll('[data-meter]');
    expect(meters).toHaveLength(4);
    expect(wrapper.find('.meter-fill').exists()).toBe(false);
    expect(meters[0]!.get('span').attributes('style')).toContain('width: 92%');
  });

  it('shows the app outcomes with «Resuelto» already chosen', () => {
    const wrapper = mount(ProductPreview, { props: { view: 'report' } });
    const outcomes = wrapper.findAll('.landing-outcome').map((outcome) => outcome.text());
    expect(outcomes).toEqual(['Fallido', 'Con pista', 'Resuelto', 'Fácil']);
    const selected = wrapper.get('.landing-outcome--selected');
    expect(selected.text()).toBe('Resuelto');
    expect(selected.find('.bi-check-lg').exists()).toBe(true);
    expect(selected.find('[data-pick-check]').exists()).toBe(true);
  });
});

describe('workflow steps', () => {
  let overflow = false;
  beforeEach(() => {
    overflow = false;
    vi.spyOn(HTMLElement.prototype, 'scrollWidth', 'get').mockImplementation(function (
      this: HTMLElement,
    ) {
      return overflow && this.classList.contains('landing-steps') ? 1200 : 0;
    });
    vi.spyOn(HTMLElement.prototype, 'clientWidth', 'get').mockReturnValue(390);
    HTMLElement.prototype.scrollTo = vi.fn<
      (options?: ScrollToOptions) => void
    >() as HTMLElement['scrollTo'];
    HTMLElement.prototype.scrollIntoView = vi.fn<HTMLElement['scrollIntoView']>();
  });

  it('works as a carousel with labelled dots when the steps overflow', async () => {
    overflow = true;
    const wrapper = mount(ProductStory, { attachTo: document.body });
    await flushPromises();
    const track = wrapper.get('.landing-steps');
    expect(track.attributes()).toMatchObject({ role: 'region', tabindex: '0' });
    const dots = wrapper.findAll('.landing-dot-button');
    expect(dots.map((dot) => dot.attributes('aria-label'))).toEqual([
      'Ir al paso 1',
      'Ir al paso 2',
      'Ir al paso 3',
    ]);
    expect(dots[0]!.attributes('aria-current')).toBe('step');
    await dots[2]!.trigger('click');
    expect(track.element.scrollTo).toHaveBeenCalledWith(
      expect.objectContaining({ behavior: 'smooth' }),
    );
  });

  it('marks no step as current when every step is visible', async () => {
    const wrapper = mount(ProductStory, { attachTo: document.body });
    await flushPromises();
    expect(wrapper.find('[aria-current]').exists()).toBe(false);
    expect(wrapper.get('.landing-steps').attributes('tabindex')).toBeUndefined();
    await wrapper.findAll('.landing-step-button')[1]!.trigger('click');
    expect(HTMLElement.prototype.scrollIntoView).toHaveBeenCalledWith({ block: 'center' });
  });

  it('follows and seeks the pinned sequence when it runs', async () => {
    const seek = vi.fn<(index: number) => boolean>(() => true);
    const wrapper = mount(ProductStory, {
      attachTo: document.body,
      global: { provide: { [landingStepsKey as symbol]: { active: ref(1), seek } } },
    });
    await flushPromises();
    const buttons = wrapper.findAll('.landing-step-button');
    expect(buttons[1]!.attributes('aria-current')).toBe('step');
    await buttons[2]!.trigger('click');
    expect(seek).toHaveBeenCalledWith(2);
    expect(HTMLElement.prototype.scrollIntoView).not.toHaveBeenCalled();
  });
});

describe('audiences', () => {
  it('names each goal the way the practice setup does', () => {
    const wrapper = mount(LandingAudiences);
    const rows = wrapper.findAll('.landing-audience');
    expect(rows.map((row) => row.get('h3').text())).toEqual([
      'Entrevistas',
      'Programación competitiva',
      'Mejorar mi lógica',
    ]);
    expect(rows.map((row) => row.get('.landing-audience-index i').classes())).toEqual([
      ['bi', 'bi-briefcase'],
      ['bi', 'bi-trophy'],
      ['bi', 'bi-lightbulb'],
    ]);
    expect(wrapper.text()).toContain('Corex no te enseña los temas: te acompaña mientras practicas.');
  });
});

describe('questions', () => {
  it('opens the first answer and keeps the accordion exclusive', () => {
    const wrapper = mount(LandingQuestions);
    const details = wrapper.findAll('details');
    expect(details).toHaveLength(6);
    expect(details.map((item) => item.attributes('name'))).toEqual(
      Array(6).fill('landing-questions'),
    );
    expect(details.map((item) => item.attributes('open') !== undefined)).toEqual([
      true,
      ...Array(5).fill(false),
    ]);
    expect(wrapper.get('h2').text()).toBe('Antes de empezar.');
  });
});
