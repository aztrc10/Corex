import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import FsrsPrimer from '@/features/landing/components/FsrsPrimer.vue';
import { DESIRED_RETENTION } from '@/shared/utils/memory';

describe('FSRS primer', () => {
  it('defines the three memory concepts in one line each', () => {
    const wrapper = mount(FsrsPrimer);
    expect(wrapper.findAll('dt').map((term) => term.text())).toEqual([
      'RRecuerdo',
      'SEstabilidad',
      'DDificultad',
    ]);
    expect(wrapper.findAll('dd')).toHaveLength(3);
  });

  it('states the review threshold from the scheduler target', () => {
    const target = `${Math.round(DESIRED_RETENTION * 100)}\u00a0%`;
    const wrapper = mount(FsrsPrimer);
    expect(wrapper.get('.landing-fsrs-rule').text()).toContain(target);
    expect(wrapper.findAll('dd')[1]!.text()).toContain(target);
  });

  it('stays self-contained, with no link leaving the page', () => {
    expect(mount(FsrsPrimer).find('a').exists()).toBe(false);
  });
});
