export interface SelectOption {
  value: string | number
  label: string
}

export interface SegmentedOption {
  value: string | number
  label: string
}

export interface RadioCardOption {
  value: string | number
  label: string
  description?: string
  icon?: string
  /** Secondary monospace detail at the end of an inline card, e.g. "Tier 1". */
  meta?: string
}
