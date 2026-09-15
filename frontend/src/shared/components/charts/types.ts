/** A point on a continuous chart; `x` is a timestamp in milliseconds. */
export interface ChartPoint {
  x: number
  y: number
}

/** A highlighted point: where the series starts, "today", or a suggested review. */
export interface ChartMarker {
  x: number
  y: number
  tone: 'start' | 'current' | 'target'
  /** Caption drawn below the point. */
  label?: string
}

/** A labelled tick placed at an exact `x`. When ticks collide, the one listed first wins. */
export interface ChartTick {
  value: number
  label: string
}

/** A horizontal reference line with its caption. */
export interface ChartThreshold {
  value: number
  label: string
}

/** One slice of a distribution. `color` is any CSS color, typically a design token. */
export interface DistributionSegment {
  key: string
  label: string
  value: number
  color: string
}
