import { ref, type Ref } from 'vue'

const KEY = 'corex.theme'

type Theme = 'light' | 'dark'

const root = () => document.documentElement

// Reactive current theme, so components (the toggle) react to changes.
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

/**
 * Paints the browser's own chrome (the status bar on phones) the color of the app header, so the
 * two read as one strip. Read from the token after the theme switched, never hardcoded.
 */
function syncThemeColor(): void {
  const meta = document.querySelector<HTMLMetaElement>('meta[name="theme-color"]')
  const surface = getComputedStyle(root()).getPropertyValue('--color-surface').trim()
  if (meta && surface) meta.content = surface
}

function apply(theme: Theme): void {
  root().setAttribute('data-theme', theme)
  activeTheme.value = theme
  syncThemeColor()
}

export function initTheme(): void {
  apply(getEffectiveTheme())
}

// A theme flip recolors nearly every element at once; with their color transitions running
// together the switch smears. Turn transitions off for the swap and restore them after it paints;
// `data-theme-motion` opts out the elements whose motion *is* the feedback (the toggle's icon).
function applyWithoutTransitions(theme: Theme): void {
  const style = document.createElement('style')
  style.textContent = '*:not([data-theme-motion]),*::before,*::after{transition:none !important}'
  document.head.append(style)
  apply(theme)
  void document.body.offsetHeight
  requestAnimationFrame(() => requestAnimationFrame(() => style.remove()))
}

export function toggleTheme(): Theme {
  const next: Theme = getEffectiveTheme() === 'dark' ? 'light' : 'dark'
  try {
    localStorage.setItem(KEY, next)
  } catch {
    /* noop */
  }
  applyWithoutTransitions(next)
  return next
}
