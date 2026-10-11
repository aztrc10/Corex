import { afterEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'

import PracticeProfileForm from '@/features/practice/components/PracticeProfileForm.vue'

function mountForm() {
  return mount(PracticeProfileForm, { props: { formId: 'practice-form' } })
}

function choose(wrapper: ReturnType<typeof mountForm>, label: string) {
  const option = wrapper.findAll('label').find((item) => item.text().startsWith(label))
  if (!option) throw new Error(`No option labelled ${label}`)

  return option.get('input').setValue(true)
}

afterEach(() => {
  vi.useRealTimers()
})

describe('PracticeProfileForm', () => {
  it('preselects where the goal is usually practised and asks the rating only on judges that rate', async () => {
    const wrapper = mountForm()

    await choose(wrapper, 'Programación competitiva')

    const judges = wrapper.findAll('input[type="checkbox"]').map((box) => [
      (box.element as HTMLInputElement).value,
      (box.element as HTMLInputElement).checked,
    ])
    expect(judges).toEqual([
      ['leetcode', false],
      ['codeforces', true],
      ['atcoder', true],
      ['cses', true],
    ])
    expect(wrapper.find('#practice-rating-codeforces').exists()).toBe(true)
    expect(wrapper.find('#practice-rating-atcoder').exists()).toBe(true)
  })

  it('keeps the judges the user picked when the goal changes afterwards', async () => {
    const wrapper = mountForm()
    await choose(wrapper, 'Entrevistas')
    await wrapper.get('input[value="cses"]').setValue(true)

    await choose(wrapper, 'Programación competitiva')

    const picked = wrapper
      .findAll('input[type="checkbox"]')
      .filter((box) => (box.element as HTMLInputElement).checked)
      .map((box) => (box.element as HTMLInputElement).value)
    expect(picked).toEqual(['leetcode', 'cses'])
  })

  it('submits the answers with the ratings given, as numbers', async () => {
    const wrapper = mountForm()
    await choose(wrapper, 'Programación competitiva')
    await choose(wrapper, 'Avanzado')
    await wrapper.get('#practice-rating-codeforces').setValue('1700')

    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toEqual({
      goal: 'competitive',
      level: 'advanced',
      platforms: ['codeforces', 'atcoder', 'cses'],
      ratings: { codeforces: 1700 },
    })
  })

  it('names every question left unanswered and submits nothing', async () => {
    const wrapper = mountForm()

    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')).toBeUndefined()
    expect(wrapper.text()).toContain('Elige para qué practicas.')
    expect(wrapper.text()).toContain('Elige tu nivel.')
    expect(wrapper.text()).toContain('Elige al menos un juez en el que practicas.')
  })

  it('rejects a rating that is not a whole number from 0 to 4000', async () => {
    const wrapper = mountForm()
    await choose(wrapper, 'Programación competitiva')
    await choose(wrapper, 'Intermedio')
    await wrapper.get('#practice-rating-codeforces').setValue('5000')

    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')).toBeUndefined()
    expect(wrapper.text()).toContain('Escribe un número entero entre 0 y 4000.')
  })

  it('asks the interview date only on the interview goal, and keeps it while the goal changes', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-10-08T15:00:00Z'))
    const wrapper = mountForm()
    await choose(wrapper, 'Programación competitiva')
    expect(wrapper.find('#practice-interview-date').exists()).toBe(false)

    await choose(wrapper, 'Entrevistas')
    await choose(wrapper, 'Intermedio')
    const date = wrapper.get('#practice-interview-date')
    expect(date.attributes('min')).toBe('2026-10-09')
    await date.setValue('2026-11-12')
    await choose(wrapper, 'Mejorar mi lógica')
    await wrapper.get('form').trigger('submit')
    await choose(wrapper, 'Entrevistas')
    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).not.toHaveProperty('interview_date')
    expect(wrapper.emitted('submit')?.[1]?.[0]).toMatchObject({
      goal: 'interview',
      interview_date: '2026-11-12',
    })
  })

  it('refuses an interview date that is not after today', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-10-08T15:00:00Z'))
    const wrapper = mountForm()
    await choose(wrapper, 'Entrevistas')
    await choose(wrapper, 'Intermedio')
    await wrapper.get('#practice-interview-date').setValue('2026-10-08')

    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')).toBeUndefined()
    expect(wrapper.text()).toContain('La fecha de la entrevista debe ser posterior a hoy.')
  })

  it('asks how far a competitive goal reaches, with the rating it stands for on the judges picked', async () => {
    const wrapper = mountForm()
    await choose(wrapper, 'Programación competitiva')
    await choose(wrapper, 'Intermedio')
    const target = () =>
      wrapper.findAll('fieldset').find((set) => set.text().includes('Union-Find'))!

    expect(target().text()).toContain('Equivale a Codeforces ~1800 · AtCoder ~1200.')

    await wrapper.get('input[value="codeforces"]').setValue(false)
    await wrapper.get('input[value="atcoder"]').setValue(false)

    expect(target().text()).not.toContain('Equivale')

    await target().findAll('input')[1]!.setValue(true)
    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({ goal: 'competitive', target_tier: 3 })
  })

  it('sends no target outside a competitive goal', async () => {
    const wrapper = mountForm()
    await choose(wrapper, 'Programación competitiva')
    await choose(wrapper, 'Intermedio')
    const target = wrapper.findAll('fieldset').find((set) => set.text().includes('Union-Find'))!
    await target.findAll('input')[1]!.setValue(true)

    await choose(wrapper, 'Entrevistas')
    await wrapper.get('form').trigger('submit')

    expect(wrapper.find('#practice-target-title').exists()).toBe(false)
    expect(wrapper.emitted('submit')?.[0]?.[0]).not.toHaveProperty('target_tier')
  })

  it('starts from the rating saved before, so it can be updated', async () => {
    const wrapper = mount(PracticeProfileForm, {
      props: {
        formId: 'practice-form',
        initial: {
          goal: 'competitive',
          level: 'advanced',
          platforms: ['codeforces'],
          ratings: { codeforces: 1500 },
          known_pattern_ids: [],
        },
      },
    })
    const rating = wrapper.get('#practice-rating-codeforces')
    expect((rating.element as HTMLInputElement).value).toBe('1500')

    await rating.setValue('1650')
    await wrapper.get('form').trigger('submit')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({ ratings: { codeforces: 1650 } })
  })

  it('points out when none of the judges picked is usual for the goal, without changing them', async () => {
    const wrapper = mountForm()
    await choose(wrapper, 'Entrevistas')
    // Picking a judge by hand keeps the selection across goal changes.
    await wrapper.get('input[value="leetcode"]').setValue(false)
    await wrapper.get('input[value="leetcode"]').setValue(true)

    expect(wrapper.text()).not.toContain('agrega Codeforces')

    await choose(wrapper, 'Programación competitiva')

    expect(wrapper.text()).toContain(
      'Para programación competitiva, agrega Codeforces, AtCoder o CSES para que te sugiramos sus problemas.',
    )
    expect((wrapper.get('input[value="leetcode"]').element as HTMLInputElement).checked).toBe(true)
  })
})
