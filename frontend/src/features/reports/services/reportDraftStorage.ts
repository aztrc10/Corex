import { versionedSessionEntry } from '@/shared/services/storage'
import type { ReportDraftFields } from '@/features/reports/types/reports'

export type ReportDraft = {
  userId: number
  /** The presets the form was opened with: a draft only comes back to the same starting point. */
  context: string
  fields: ReportDraftFields
}

/** The attempt being written, kept for the tab's session: a stray tap on the navigation loses nothing. */
export const reportDraftStorage = versionedSessionEntry<ReportDraft>(
  'corex.reports.draft',
  1,
  (stored) =>
    typeof stored.userId === 'number' &&
    typeof stored.context === 'string' &&
    typeof stored.fields === 'object' &&
    stored.fields !== null
      ? (stored as ReportDraft)
      : null,
)
