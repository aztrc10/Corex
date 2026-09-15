import type {
  MemoryStrength,
  PatternStateName,
  ProblemDifficulty,
  ReportResult,
} from 'types/memory'

// Single source of the Spanish labels for the FSRS memory model.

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
