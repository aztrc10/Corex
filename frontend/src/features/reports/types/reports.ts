import type {
  MemoryStrength,
  PatternState,
  PatternStateName,
  PatternSummary,
  ProblemDifficulty,
  ProblemPlatform,
  ProblemSource,
  ReportResult,
} from 'types/memory';

export type ReportOrder = 'latest' | 'oldest';

/** The pattern's memory as it is today, attached to every report by the API. */
export type ReportPatternState = {
  state: PatternStateName;
  stability: number | null;
  difficulty: number | null;
  /** Recall probability stored at the last review. */
  retrievability: number | null;
  /** Recall probability right now; null until the state has a stability. */
  retention: number | null;
  strength: MemoryStrength;
  last_review: string | null;
  next_review_due: string | null;
};

/**
 * The problem a report names. Outside the catalog it has no id or slug; its link, when there is one,
 * is the one the API rebuilt from the judge id.
 */
export type ReportProblem = {
  id: number | null;
  problem_name: string;
  slug: string | null;
  url: string | null;
  difficulty: ProblemDifficulty | null;
  platform: ProblemPlatform | null;
  source: ProblemSource;
};

export type ReportItem = {
  id: number;
  result: ReportResult;
  /** Milliseconds. */
  review_duration: number | null;
  created_at: string;
  problem: ReportProblem;
  pattern: PatternSummary;
  /** Missing when the pattern has no memory state yet. */
  pattern_state?: ReportPatternState;
};

/**
 * A catalog problem goes by `problem_id`; one outside the catalog by its judge link, its title, or
 * both. The API refuses a mix of the two.
 */
export type ReportPayload = {
  problem_id?: number;
  problem_url?: string;
  problem_title?: string;
  /** The judge's rating the user gives a Codeforces or AtCoder problem outside the catalog. */
  problem_rating?: number;
  pattern_id: number;
  result: ReportResult;
  /** Milliseconds, or null when the attempt was not timed. */
  review_duration: number | null;
};

export type ReportFeedbackMeta = {
  schedule_advanced: boolean;
  strength: MemoryStrength;
  /** The pattern was already scheduled far out: the attempt is saved, the schedule is not moved. */
  cooldown_active: boolean;
  cooldown_remaining_hours: number | null;
  /** Retention the pattern had when this attempt arrived; null on a first review or a cooldown. */
  retention_on_arrival: number | null;
  next_review_due: string | null;
};

/** A recorded attempt: the API feedback plus the pattern it was practiced under. */
export type ReportFeedback = {
  message: string;
  state: PatternState;
  meta: ReportFeedbackMeta;
  pattern: PatternSummary;
};

/**
 * A problem of the user catalog, as the report form needs it: the problem picker, a preset problem
 * and the guided review's suggestion all fit this shape.
 */
export type ProblemOption = {
  id: number;
  problem_name: string;
  slug: string;
  url: string | null;
  difficulty: ProblemDifficulty | null;
  /** The judge's own rating (Codeforces, or the AtCoder Problems estimate). */
  rating?: number | null;
  platform?: ProblemPlatform | null;
  /** The patterns it can be practiced under. */
  patterns: PatternSummary[];
};

export type ReportFilters = {
  from: string;
  to: string;
  pattern_id: number | '';
  result: ReportResult | '';
  order: ReportOrder;
  page: number;
};

/** The search of the report form's problem picker. */
export type ProblemPickerFilters = {
  problem_name: string;
  difficulty: ProblemDifficulty | '';
  platform: ProblemPlatform | '';
  /** Pattern slug. */
  pattern: string;
  page: number;
};

/**
 * What the user has put into the report form, kept as a draft so leaving the page loses nothing.
 * `pattern` is the settled pattern, null once the user let go of it.
 */
export type ReportDraftFields = {
  problem: ProblemOption | null;
  problemSettled: boolean;
  pattern: PatternSummary | null;
  patternId: number | null;
  result: ReportResult | null;
  minutes: string;
  seconds: string;
  outside: boolean;
  outsideUrl: string;
  outsideTitle: string;
  outsideRating: string;
  outsidePatternId: number | null;
};
