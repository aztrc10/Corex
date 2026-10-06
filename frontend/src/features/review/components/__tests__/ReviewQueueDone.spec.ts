import { describe, expect, it } from 'vitest'
import { mount, RouterLinkStub } from '@vue/test-utils'

import ReviewQueueDone from '@/features/review/components/ReviewQueueDone.vue'

function summary(reviewed: number, skipped: number): string {
  return mount(ReviewQueueDone, {
    props: { reviewed, skipped },
    global: { stubs: { RouterLink: RouterLinkStub } },
  })
    .get('p')
    .text()
}

describe('ReviewQueueDone', () => {
  // A step also stays unreviewed when its attempt went under another pattern, so it never says the
  // user chose to leave it.
  it('says how many steps stayed unreviewed without claiming the user left them', () => {
    expect(summary(1, 2)).toBe('Registraste 1 repaso. Quedaron 2 sin repasar.')
    expect(summary(2, 1)).toBe('Registraste 2 repasos. Quedó 1 sin repasar.')
  })

  it('says so when nothing was reviewed', () => {
    expect(summary(0, 3)).toBe('No registraste ningún repaso esta vez. Quedaron 3 sin repasar.')
  })
})
