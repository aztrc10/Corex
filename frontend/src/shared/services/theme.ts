import { ref, type Ref } from 'vue'

const KEY = 'corex.theme'

type Theme = 'light' | 'dark'

const root = () => document.documentElement

// Reactive current theme, so components (toggle, video background) react to changes.
export const activeTheme: Ref<Theme> = ref('light')

function stored(): string | null {
  try {
    return localStorage.getItem(KEY)
  } catch {
    return null
  }
}

function systemPrefersDark(): boolean {
  return window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false
}

export function getEffectiveTheme(): Theme {
  const pref = stored()
  if (pref === 'light' || pref === 'dark') return pref
  return systemPrefersDark() ? 'dark' : 'light'
}

function apply(theme: Theme): void {
  root().setAttribute('data-theme', theme)
  activeTheme.value = theme
}

export function initTheme(): void {
  apply(getEffectiveTheme())
}

export function toggleTheme(): Theme {
  const next: Theme = getEffectiveTheme() === 'dark' ? 'light' : 'dark'
  try {
    localStorage.setItem(KEY, next)
  } catch {
    /* noop */
  }
  apply(next)
  return next
}
