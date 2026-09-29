import { describe, expect, it } from 'vitest';
import {
  COMPACT_FRAME,
  curvePath,
  retentionAt,
  STAGE_FRAME,
} from '@/features/landing/utils/memoryCurve';

describe('memory curve', () => {
  it('draws both curves from full retention at the chart origin', () => {
    expect(curvePath('forget', STAGE_FRAME)).toMatch(/^M40 40C/);
    expect(curvePath('review', COMPACT_FRAME)).toMatch(/^M16 20C.*L.*C/);
  });

  it('reads the forgetting curve from 100% down to its end value', () => {
    expect(retentionAt('forget', 0)).toBe(1);
    expect(retentionAt('forget', 1)).toBeCloseTo(0.0733, 3);
    const readings = [0.2, 0.4, 0.6, 0.8].map((progress) => retentionAt('forget', progress));
    readings.reduce((previous, value) => {
      expect(value).toBeLessThan(previous);
      return value;
    }, 1);
  });

  it('climbs back to 100% at the review and settles higher than without it', () => {
    const readings = Array.from({ length: 101 }, (_, index) => retentionAt('review', index / 100));
    const lowest = Math.min(...readings.slice(0, 50));
    expect(lowest).toBeCloseTo(0.6467, 2);
    expect(Math.max(...readings.slice(readings.indexOf(lowest)))).toBeGreaterThan(0.98);
    expect(retentionAt('review', 1)).toBeCloseTo(0.76, 3);
    expect(retentionAt('review', 1)).toBeGreaterThan(retentionAt('forget', 1));
  });

  it('clamps progress outside the drawn range', () => {
    expect(retentionAt('forget', -1)).toBe(1);
    expect(retentionAt('forget', 2)).toBeCloseTo(0.0733, 3);
  });
});
