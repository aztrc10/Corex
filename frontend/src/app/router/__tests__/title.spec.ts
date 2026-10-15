import { describe, expect, it } from 'vitest'
import { createMemoryHistory, type RouteLocationNormalized } from 'vue-router'

import { createAppRouter } from '@/app/router'
import { syncDocumentTitle } from '@/app/router/title'

const router = createAppRouter(createMemoryHistory())

function titleAt(path: string) {
  syncDocumentTitle(router.resolve(path) as RouteLocationNormalized)
  return document.title
}

describe('syncDocumentTitle', () => {
  it('names each public page as it was prerendered', () => {
    expect(titleAt('/')).toBe('Corex — Repaso espaciado para LeetCode y Codeforces')
    expect(titleAt('/privacidad')).toBe('Aviso de privacidad — Corex')
    expect(titleAt('/terminos/')).toBe('Términos de uso — Corex')
  })

  it('leaves private screens as plain Corex', () => {
    expect(titleAt('/app/patterns')).toBe('Corex')
    expect(titleAt('/auth/login')).toBe('Corex')
  })
})
