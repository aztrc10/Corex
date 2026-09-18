import type { Tone } from '@/shared/utils/tone'
import type {
  MemoryStrength,
  PatternStateName,
  ProblemDifficulty,
  ReportResult,
} from 'types/memory'

// Single source of the Spanish labels and colors for the FSRS memory model.

/** Recall probability the scheduler aims for; the API sends it with each curve, this is the fallback. */
export const DESIRED_RETENTION = 0.9

export const RESULT_LABEL: Record<ReportResult, string> = {
  easy_solved: 'Fácil',
  solved: 'Resuelto',
  hinted: 'Con pista',
  failed: 'Fallido',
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

export const STRENGTH_TONE: Record<MemoryStrength, Tone> = {
  building: 'default',
  fragile: 'danger',
  growing: 'telemetry',
  solid: 'success',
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
