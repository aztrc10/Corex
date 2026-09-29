// Illustrative retention curves for «El método». Points are [time, retention], both in 0..1, so one
// definition renders at any chart size and the live readout samples exactly what the stroke draws.
type Point = readonly [number, number];
type Segment = { readonly curve: readonly [Point, Point, Point] } | { readonly line: Point };

export type MemoryCurveName = 'forget' | 'review';

/** Where the review happens along the time axis. */
export const REVIEW_TIME = 0.2759;

const CURVES: Record<MemoryCurveName, { start: Point; segments: readonly Segment[] }> = {
  forget: {
    start: [0, 1],
    segments: [{ curve: [[0.1207, 0.5667], [0.3103, 0.2333], [1, 0.0733]] }],
  },
  review: {
    start: [0, 1],
    segments: [
      { curve: [[0.069, 0.8333], [0.1552, 0.7067], [REVIEW_TIME, 0.6467]] },
      { line: [REVIEW_TIME, 1] },
      { curve: [[0.4483, 0.9], [0.7241, 0.8133], [1, 0.76]] },
    ],
  },
};

export interface ChartFrame {
  width: number;
  height: number;
  left: number;
  right: number;
  top: number;
  bottom: number;
}

export const STAGE_FRAME: ChartFrame = {
  width: 640,
  height: 380,
  left: 40,
  right: 620,
  top: 40,
  bottom: 340,
};
export const COMPACT_FRAME: ChartFrame = {
  width: 320,
  height: 190,
  left: 16,
  right: 304,
  top: 20,
  bottom: 160,
};

export function toFrame([time, retention]: Point, frame: ChartFrame): [number, number] {
  return [
    frame.left + time * (frame.right - frame.left),
    frame.top + (1 - retention) * (frame.bottom - frame.top),
  ];
}

const round = (value: number) => Math.round(value * 10) / 10;

export function curvePath(name: MemoryCurveName, frame: ChartFrame): string {
  const { start, segments } = CURVES[name];
  const at = (point: Point) => toFrame(point, frame).map(round).join(' ');
  return [
    `M${at(start)}`,
    ...segments.map((segment) =>
      'curve' in segment ? `C${segment.curve.map(at).join(' ')}` : `L${at(segment.line)}`,
    ),
  ].join('');
}

// Dense polyline of each curve in stage units: cumulative stroke length and retention per sample.
// `pathLength="1"` makes the stroke dash progress proportional to this length.
const SAMPLES = 64;
const samples = Object.fromEntries(
  (Object.keys(CURVES) as MemoryCurveName[]).map((name) => {
    const { start, segments } = CURVES[name];
    const points: Point[] = [start];
    let from = start;
    for (const segment of segments) {
      if ('line' in segment) {
        points.push(segment.line);
        from = segment.line;
        continue;
      }
      const [c1, c2, to] = segment.curve;
      for (let step = 1; step <= SAMPLES; step++) {
        const t = step / SAMPLES;
        const u = 1 - t;
        const blend = (axis: 0 | 1) =>
          u ** 3 * from[axis] + 3 * u ** 2 * t * c1[axis] + 3 * u * t ** 2 * c2[axis] + t ** 3 * to[axis];
        points.push([blend(0), blend(1)]);
      }
      from = to;
    }
    let length = 0;
    const rows = points.map((point, index) => {
      if (index > 0) {
        const [x0, y0] = toFrame(points[index - 1]!, STAGE_FRAME);
        const [x1, y1] = toFrame(point, STAGE_FRAME);
        length += Math.hypot(x1 - x0, y1 - y0);
      }
      return { length, retention: point[1] };
    });
    return [name, rows.map((row) => ({ ...row, length: row.length / length }))];
  }),
) as Record<MemoryCurveName, { length: number; retention: number }[]>;

/** Retention at the tip of the stroke once `progress` (0..1) of the curve has been drawn. */
export function retentionAt(name: MemoryCurveName, progress: number): number {
  const rows = samples[name];
  const target = Math.min(1, Math.max(0, progress));
  const index = rows.findIndex((row) => row.length >= target);
  if (index <= 0) return rows[0]!.retention;
  const previous = rows[index - 1]!;
  const next = rows[index]!;
  const span = next.length - previous.length || 1;
  return previous.retention + ((target - previous.length) / span) * (next.retention - previous.retention);
}
