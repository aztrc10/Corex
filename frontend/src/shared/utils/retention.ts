import { DESIRED_RETENTION } from '@/shared/utils/memory';

// FSRS-6 forgetting curve, shared by presentation-only examples.
const DECAY = -0.1542;
const FACTOR = DESIRED_RETENTION ** (1 / DECAY) - 1;

export function retentionAfter(elapsedDays: number, stability: number): number {
  return (1 + (FACTOR * Math.max(0, elapsedDays)) / stability) ** DECAY;
}
