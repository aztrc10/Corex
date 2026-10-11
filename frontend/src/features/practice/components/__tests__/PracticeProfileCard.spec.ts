import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'

import PracticeProfileCard from '@/features/practice/components/PracticeProfileCard.vue'
import * as practiceService from '@/features/practice/services/practiceService'
import { useAuthStore } from '@/features/auth/stores/authStore'
import type { User } from '@/features/auth/services/authService'

vi.mock('@/features/practice/services/practiceService')
vi.mock('@/features/roadmap/services/roadmapService')

enableAutoUnmount(afterEach)

const interviewee: User = {
  id: 1,
  name: 'Ada Lovelace',
  username: null,
  email: 'ada@corex.app',
  role: 'user',
  has_completed_onboarding: true,
  practice: {
    goal: 'interview',
    level: 'intermediate',
    platforms: ['leetcode'],
    ratings: {},
    known_pattern_ids: [4],
    interview_date: '2026-11-12',
  },
  last_login_at: null,
  created_at: '2026-01-01T00:00:00.000000Z',
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(new Date('2026-10-08T15:00:00Z'))
  setActivePinia(createPinia())
  vi.clearAllMocks()
  useAuthStore().user = structuredClone(interviewee)
  vi.mocked(practiceService.save).mockImplementation(async (profile) => ({
    data: { message: 'Perfil de práctica guardado.', data: { ...interviewee, practice: profile } },
  }) as unknown as Awaited<ReturnType<typeof practiceService.save>>)
})

afterEach(() => {
  vi.useRealTimers()
})

/** Opens the profile editor, as the card's own button does, and picks a goal on it. */
async function switchGoal(wrapper: ReturnType<typeof mount>, goal: string) {
  await wrapper.findAll('button').find((item) => item.text().includes('Editar perfil'))!.trigger('click')
  const option = document.body.querySelectorAll('label')
  const target = [...option].find((item) => item.textContent?.trim().startsWith(goal))!
  target.querySelector('input')!.click()
  await flushPromises()
  document.body.querySelector<HTMLFormElement>('#practice-profile-edit')!.requestSubmit()
  await flushPromises()
}

function buttonIn(text: string) {
  return [...document.body.querySelectorAll('button')].find((item) => item.textContent?.trim() === text)
}

/** Signs in the interviewee with another profile in place of theirs. */
function practising(practice: Partial<NonNullable<User['practice']>>) {
  useAuthStore().user = { ...structuredClone(interviewee), practice: { ...interviewee.practice!, ...practice } }
}

describe('PracticeProfileCard', () => {
  it('shows the interview still ahead', () => {
    const wrapper = mount(PracticeProfileCard, { attachTo: document.body })

    expect(wrapper.text()).toContain('12 de noviembre · en 35 días')
  })

  it('shows the known patterns chosen at setup without a way to add more', () => {
    const wrapper = mount(PracticeProfileCard, { attachTo: document.body })

    expect(wrapper.text()).toContain('1 patrón')
    expect(wrapper.text()).toContain('Se eligen al configurar tu práctica')
    expect(wrapper.findAll('button').map((button) => button.text())).toEqual(['Editar perfil'])
  })

  it('asks before leaving the interview goal, saying the date goes and the progress stays', async () => {
    const wrapper = mount(PracticeProfileCard, { attachTo: document.body })

    await switchGoal(wrapper, 'Programación competitiva')

    expect(practiceService.save).not.toHaveBeenCalled()
    expect(document.body.textContent).toContain('¿Cambiar a Programación competitiva?')
    expect(document.body.textContent).toContain(
      'Se borrará la fecha de tu entrevista (12 de noviembre) y tus repasos volverán a su calendario normal. Tus repasos, tu memoria, tus métricas y los patrones que dominas se conservan.',
    )

    buttonIn('Cambiar de modo')!.click()
    await flushPromises()

    expect(practiceService.save).toHaveBeenCalledWith(
      expect.objectContaining({ goal: 'competitive', known_pattern_ids: [4] }),
    )
    expect(vi.mocked(practiceService.save).mock.calls[0]![0]).not.toHaveProperty('interview_date')
  })

  it('goes back to the editor with the answers given when the change is cancelled', async () => {
    const wrapper = mount(PracticeProfileCard, { attachTo: document.body })
    await switchGoal(wrapper, 'Mejorar mi lógica')

    buttonIn('Cancelar')!.click()
    await flushPromises()

    expect(practiceService.save).not.toHaveBeenCalled()
    const general = [...document.body.querySelectorAll<HTMLInputElement>('input[type="radio"]')].find(
      (input) => input.value === 'general',
    )
    expect(general?.checked).toBe(true)
  })

  it('asks before leaving the competitive goal, saying the target and its progress go', async () => {
    practising({ goal: 'competitive', platforms: ['codeforces'], target_tier: 4, interview_date: null })
    const wrapper = mount(PracticeProfileCard, { attachTo: document.body })

    await switchGoal(wrapper, 'Mejorar mi lógica')

    expect(practiceService.save).not.toHaveBeenCalled()
    expect(document.body.textContent).toContain('¿Cambiar a Mejorar mi lógica?')
    expect(document.body.textContent).toContain(
      'Se borrará tu meta (hasta Tier 4 · Avanzado) y dejarás de ver tu avance hacia ella en el resumen. Tus repasos, tu memoria, tus métricas y los patrones que dominas se conservan.',
    )
  })

  it('asks before any goal change, even when nothing is lost', async () => {
    practising({ goal: 'general', interview_date: null })
    const wrapper = mount(PracticeProfileCard, { attachTo: document.body })

    await switchGoal(wrapper, 'Programación competitiva')

    expect(document.body.textContent).toContain(
      'Verás los patrones de Programación competitiva. Tus repasos, tu memoria, tus métricas y los patrones que dominas se conservan.',
    )
  })

  it('saves at once when the goal stays the same', async () => {
    practising({ goal: 'general', interview_date: null })
    const wrapper = mount(PracticeProfileCard, { attachTo: document.body })

    await switchGoal(wrapper, 'Mejorar mi lógica')

    expect(practiceService.save).toHaveBeenCalledWith(expect.objectContaining({ goal: 'general' }))
    expect(buttonIn('Cambiar de modo')).toBeUndefined()
  })
})
