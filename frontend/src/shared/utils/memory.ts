import type { StateTone, Tone } from '@/shared/utils/tone'
import type {
  MemoryStrength,
  PatternStateName,
  ProblemDifficulty,
  ProblemPlatform,
  ReportResult,
} from 'types/memory'

// Single source of the Spanish labels and colors for the FSRS memory model.

/** Recall probability the scheduler aims for; the API sends it with each curve, this is the fallback. */
export const DESIRED_RETENTION = 0.9

/** Below the target but still recoverable with a review soon; under this, action is needed. */
export const FAIR_RETENTION = 0.8

export const RESULT_LABEL: Record<ReportResult, string> = {
  easy_solved: 'Fácil',
  solved: 'Resuelto',
  hinted: 'Con pista',
  failed: 'Fallido',
}

export const RESULT_ICON: Record<ReportResult, string> = {
  easy_solved: 'bi-emoji-smile',
  solved: 'bi-check-lg',
  hinted: 'bi-lightbulb',
  failed: 'bi-x-lg',
}

export const STRENGTH_LABEL: Record<MemoryStrength, string> = {
  building: 'En construcción',
  fragile: 'Frágil',
  growing: 'Creciendo',
  solid: 'Sólido',
}

export const STATE_LABEL: Record<PatternStateName, string> = {
  learning: 'Aprendiendo',
  review: 'Repaso',
  relearning: 'Reaprendiendo',
}

export const DIFFICULTY_LABEL: Record<ProblemDifficulty, string> = {
  easy: 'Fácil',
  medium: 'Media',
  hard: 'Difícil',
}

/**
 * Accessible name of a link that opens a problem on its judge; "other" sites are not named.
 */
export function openProblemLabel(problemName: string, platform: ProblemPlatform | null): string {
  return platform && platform !== 'other'
    ? `Abrir ${problemName} en ${PLATFORM_LABEL[platform]}`
    : `Abrir ${problemName}`
}

export const PLATFORM_LABEL: Record<ProblemPlatform, string> = {
  leetcode: 'LeetCode',
  codeforces: 'Codeforces',
  atcoder: 'AtCoder',
  cses: 'CSES',
  other: 'Otro sitio',
}

export const STRENGTH_TONE: Record<MemoryStrength, StateTone> = {
  building: 'default',
  fragile: 'danger',
  growing: 'warning',
  solid: 'success',
}

export const RESULT_TONE: Record<ReportResult, Tone> = {
  easy_solved: 'success',
  solved: 'telemetry',
  hinted: 'warning',
  failed: 'danger',
}

/** Green on target, amber while close to it, red below; neutral without a measure. */
export function retentionTone(retention: number | null): StateTone {
  if (retention === null) return 'default'
  if (retention >= DESIRED_RETENTION) return 'success'

  return retention >= FAIR_RETENTION ? 'warning' : 'danger'
}

/** Color role of each difficulty, shared by the badges and the stat cards. */
export const DIFFICULTY_TONE: Record<
  ProblemDifficulty,
  Extract<Tone, 'success' | 'warning' | 'danger'>
> = {
  easy: 'success',
  medium: 'warning',
  hard: 'danger',
}

/** FSRS difficulty (1–10) on the same easy/medium/hard scale as the problems. */
export function difficultyLevel(score: number | null | undefined): ProblemDifficulty | null {
  if (score === null || score === undefined) return null
  if (score < 4) return 'easy'

  return score < 7 ? 'medium' : 'hard'
}
