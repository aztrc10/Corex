/** Column spec for BaseTable. `key` names the row field and the `cell-<key>` slot. */
export interface TableColumn {
  key: string
  label: string
  align?: 'left' | 'right'
  width?: string
  mono?: boolean
  muted?: boolean
  truncate?: boolean
  maxWidth?: string
  /** Keeps the header readable by screen readers while hiding it visually. */
  srOnly?: boolean
}

/** A filter in use, as BaseFilterBar lists it while its panel is folded. */
export interface ActiveFilter<K extends string = string> {
  key: K
  /** What it narrows to, e.g. "Tier 5 · Especialista" or a quoted search. */
  label: string
}
