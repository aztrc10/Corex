import { describe, expect, it } from 'vitest';

import { retentionAfter } from '@/shared/utils/retention';
import { DESIRED_RETENTION } from '@/shared/utils/memory';
import { exampleCurve, exampleState } from '@/features/onboarding/demo/forgetting';
import { scheduleDemo } from '@/features/onboarding/demo/scheduleDemo';

const NOW = new Date('2026-09-24T12:00:00.000Z');

describe('forgetting curve', () => {
  // The property the whole scheduler rests on, mirrored from Retrievability.php.
  it('reaches the target retention exactly when elapsed time equals stability', () => {
    expect(retentionAfter(12, 12)).toBeCloseTo(DESIRED_RETENTION, 10);
  });

  it('starts at full recall and only ever falls', () => {
    const curve = exampleCurve(exampleState(NOW, 8, 5, 'growing'));
    const values = curve.points.map((point) => point.retention);

    expect(values[0]).toBe(1);
    values.slice(1).forEach((value, index) => expect(value).toBeLessThan(values[index]!));
  });

  it('samples up to twice the interval, like the API', () => {
    const state = exampleState(NOW, 8, 5, 'growing');
    const curve = exampleCurve(state);
    const span =
      new Date(curve.points[curve.points.length - 1]!.at).getTime() -
      new Date(curve.points[0]!.at).getTime();

    expect(curve.points).toHaveLength(25);
    expect(span).toBe(16 * 86_400_000);
  });
});

describe('scheduleDemo', () => {
  it('puts one review before today, one on it and three after', () => {
    const { reviews } = scheduleDemo('2026-09-24');

    expect(reviews.map((review) => review.due_date)).toEqual([
      '2026-09-22',
      '2026-09-24',
      '2026-09-26',
      '2026-09-28',
      '2026-09-30',
    ]);
    expect(reviews.filter((review) => review.is_overdue)).toHaveLength(1);
  });

  it('crosses month boundaries without drifting a day', () => {
    const { reviews } = scheduleDemo('2026-10-01');

    expect(reviews[0]!.due_date).toBe('2026-09-29');
  });

  it('uses ids no real pattern can have', () => {
    expect(scheduleDemo('2026-09-24').reviews.every((review) => review.pattern.id < 0)).toBe(true);
  });
});
