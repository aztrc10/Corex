import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'

import CandidateApprovalModal from '@/features/admin/components/CandidateApprovalModal.vue'
import type { Pattern, ProblemCandidate } from '@/features/admin/types/admin'

function pattern(id: number, name: string): Pattern {
  return {
    id,
    pattern_name: name,
    slug: name.toLowerCase(),
    tier: 1,
    track: 'both',
    description: null,
    sort_order: id,
    created_at: '2026-09-01T10:00:00.000000Z',
    updated_at: '2026-09-01T10:00:00.000000Z',
  }
}

const greedy = pattern(12, 'Greedy')
const sorting = pattern(13, 'Sorting')
const hashing = pattern(14, 'Hashing')

function vote(option: Pattern, votes: number) {
  const { id, pattern_name, slug, tier } = option

  return { pattern: { id, pattern_name, slug, tier }, votes }
}

const candidate: ProblemCandidate = {
  id: 7,
  platform: 'codeforces',
  external_id: '1850A',
  url: 'https://codeforces.com/problemset/problem/1850/A',
  suggested_name: 'To My Critics',
  suggested_rating: null,
  reporters: 5,
  votes: [vote(greedy, 2), vote(sorting, 2), vote(hashing, 1)],
  first_reported_at: '2026-09-20T18:04:00.000000Z',
  last_reported_at: '2026-09-27T21:40:00.000000Z',
}

describe('CandidateApprovalModal', () => {
  it('starts from every pattern tied for the most votes', async () => {
    const wrapper = mount(CandidateApprovalModal, {
      props: { open: true, candidate, patternOptions: [hashing, sorting, greedy] },
      global: { stubs: { teleport: true } },
    })

    await wrapper.find('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({
      problem_name: 'To My Critics',
      pattern_ids: [greedy.id, sorting.id],
    })
  })

  // Otherwise the preselected patterns would be sent without a box to untick them.
  it('keeps the voted patterns on screen when the catalog failed to load', async () => {
    const wrapper = mount(CandidateApprovalModal, {
      props: { open: true, candidate, patternOptions: [] },
      global: { stubs: { teleport: true } },
    })
    const boxes = wrapper.findAll('input[type="checkbox"]')

    expect(boxes.map((box) => (box.element as HTMLInputElement).checked)).toEqual([
      true,
      true,
      false,
    ])

    await boxes[1]!.setValue(false)
    await wrapper.find('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({ pattern_ids: [greedy.id] })
  })

  it('starts the rating from the median reporters gave and sends it', async () => {
    const wrapper = mount(CandidateApprovalModal, {
      props: { open: true, candidate: { ...candidate, suggested_rating: 800 }, patternOptions: [greedy] },
      global: { stubs: { teleport: true } },
    })

    expect((wrapper.get('#candidate-rating').element as HTMLInputElement).value).toBe('800')
    await wrapper.get('#candidate-rating').setValue('900')
    await wrapper.find('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({ rating: 900 })
  })

  it('asks no rating for a judge that has none', () => {
    const wrapper = mount(CandidateApprovalModal, {
      props: {
        open: true,
        candidate: { ...candidate, platform: 'leetcode', external_id: 'jump-game-vi' },
        patternOptions: [greedy],
      },
      global: { stubs: { teleport: true } },
    })

    expect(wrapper.find('#candidate-rating').exists()).toBe(false)
  })
})
