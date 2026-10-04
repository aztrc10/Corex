import { afterEach, describe, expect, it } from 'vitest';
import { enableAutoUnmount, mount } from '@vue/test-utils';

enableAutoUnmount(afterEach);

import ProblemPicker from '@/features/reports/components/ProblemPicker.vue';
import type { ProblemOption } from '@/features/reports/types/reports';
import type { PatternSummary } from 'types/memory';

const unionFind: PatternSummary = {
  id: 7,
  pattern_name: 'Union-Find',
  slug: 'union-find',
  tier: 3,
};
const graphs: PatternSummary = { id: 9, pattern_name: 'BFS / DFS', slug: 'bfs-dfs', tier: 1 };

const problems = [
  {
    id: 1,
    problem_name: 'Number of Islands',
    slug: 'number-of-islands',
    url: 'https://example.test/1',
    difficulty: 'medium',
    patterns: [unionFind, graphs],
  },
] as unknown as ProblemOption[];

function mountPicker(lockedPattern: PatternSummary | null = null) {
  return mount(ProblemPicker, {
    props: {
      problems,
      meta: null,
      filters: { problem_name: '', difficulty: '', platform: '', pattern: '', page: 1 },
      patternOptions: [unionFind, graphs],
      lockedPattern,
      status: 'ok' as const,
      selectedId: null,
    },
  });
}

describe('ProblemPicker', () => {
  it('offers the pattern filter while the pattern is still an open question', () => {
    expect(mountPicker().find('#report-problem-pattern').exists()).toBe(true);
  });

  // A live pattern select would silently undo the reason the user arrived here.
  it('drops only the pattern filter once the pattern is settled', () => {
    const wrapper = mountPicker(unionFind);

    expect(wrapper.find('#report-problem-pattern').exists()).toBe(false);
    expect(wrapper.find('#report-problem-search').exists()).toBe(true);
    expect(wrapper.find('#report-problem-difficulty').exists()).toBe(true);
    expect(wrapper.find('#report-problem-platform').exists()).toBe(true);
  });

  it('offers all supported platforms and emits selection and clearing without losing the problem', async () => {
    const wrapper = mountPicker();
    await wrapper.setProps({ selectedId: 1 });
    const select = wrapper.get('#report-problem-platform');
    expect(select.findAll('option').map((option) => option.text())).toEqual([
      'Todas',
      'LeetCode',
      'Codeforces',
      'AtCoder',
      'CSES',
      'Otro sitio',
    ]);
    await select.setValue('codeforces');
    await select.setValue('');
    expect(wrapper.emitted('search')).toEqual([[{ platform: 'codeforces' }], [{ platform: '' }]]);
    expect(wrapper.find('[aria-pressed="true"]').exists()).toBe(true);
  });

  it('shows the filtered count and an empty state for a platform with no matches', async () => {
    const wrapper = mountPicker();
    await wrapper.setProps({
      problems: [],
      filters: { problem_name: '', difficulty: '', platform: 'cses', pattern: '', page: 1 },
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 0, from: null, to: null },
    });
    expect(wrapper.text()).toContain('problemas coinciden');
    expect(wrapper.text()).toContain('Ningún problema coincide');
  });

  it('repeats no chip for the settled pattern, but still names the others', () => {
    const wrapper = mountPicker(unionFind);

    expect(wrapper.text()).not.toContain('Union-Find');
    expect(wrapper.text()).toContain('BFS / DFS');
  });

  it('names every pattern when none is settled', () => {
    const wrapper = mountPicker();

    expect(wrapper.text()).toContain('Union-Find');
    expect(wrapper.text()).toContain('BFS / DFS');
  });
});
