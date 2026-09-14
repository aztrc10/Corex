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
