import { describe, expect, it } from 'vitest'
import { RouterLinkStub, mount } from '@vue/test-utils'

import ProblemCardList from '@/features/problems/components/ProblemCardList.vue'
import ProblemsTable from '@/features/problems/components/ProblemsTable.vue'
import type { CatalogProblem } from '@/features/problems/types/problems'

const problem: CatalogProblem = {
  id: 1,
  problem_name: 'To My Critics',
  slug: 'to-my-critics',
  url: 'https://codeforces.com/problemset/problem/1850/A',
  platform: 'codeforces',
  description: null,
  difficulty: 'easy',
  rating: null,
  patterns: [{ id: 3, pattern_name: 'Greedy', slug: 'greedy', tier: 2 }],
}

describe.each([
  ['ProblemsTable', ProblemsTable],
  ['ProblemCardList', ProblemCardList],
])('%s', (_name, component) => {
  it('links each problem to its detail and to the report form with it already chosen', () => {
    const wrapper = mount(component, {
      props: { problems: [problem] },
      global: { stubs: { RouterLink: RouterLinkStub } },
    })

    const targets = wrapper.findAllComponents(RouterLinkStub).map((link) => link.props('to'))

    expect(targets).toContainEqual({ name: 'problems.show', params: { problem: 'to-my-critics' } })
    expect(targets).toContainEqual({ name: 'reports.create', query: { problem: 'to-my-critics' } })
    expect(wrapper.text()).toContain('Codeforces')
  })
})
