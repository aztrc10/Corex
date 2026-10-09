import { describe, expect, it } from 'vitest'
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
})
