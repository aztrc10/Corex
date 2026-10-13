import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { Mock } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';

type AnyMockFn = (...args: never[]) => unknown;

vi.mock('@/features/reports/services/reportService', () => ({
  list: vi.fn<AnyMockFn>(),
  show: vi.fn<AnyMockFn>(),
  create: vi.fn<AnyMockFn>(),
}));

vi.mock('@/features/problems/services/problemService', () => ({
  list: vi.fn<AnyMockFn>(),
  show: vi.fn<AnyMockFn>(),
}));

import type { User } from '@/features/auth/services/authService';
import { useAuthStore } from '@/features/auth/stores/authStore';
import * as problemService from '@/features/problems/services/problemService';
import * as reportService from '@/features/reports/services/reportService';
import { useReportFormStore } from '@/features/reports/stores/reportFormStore';
import type { ReportDraftFields, ReportPayload } from '@/features/reports/types/reports';
import type { PatternSummary } from 'types/memory';

const create = reportService.create as unknown as Mock<AnyMockFn>;
const showProblem = problemService.show as unknown as Mock<AnyMockFn>;

const payload: ReportPayload = {
  problem_id: 1,
  pattern_id: 1,
  result: 'solved',
  review_duration: 401_000,
};
const pattern: PatternSummary = {
  id: 1,
  pattern_name: 'HashMap / HashSet',
  slug: 'hashmap-hashset',
  tier: 1,
};

describe('reportFormStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('keeps the feedback of a recorded attempt', async () => {
    create.mockResolvedValue({
      data: {
        message: '¡Bien! Vas afianzando este patrón.',
        data: { state: 'review', stability: 12.4 },
        meta: {
          schedule_advanced: true,
          strength: 'growing',
          cooldown_active: false,
          cooldown_remaining_hours: null,
          retention_on_arrival: 0.91,
          next_review_due: '2026-09-20T09:00:00.000000Z',
        },
      },
    });
    const store = useReportFormStore();

    expect(await store.submit(payload, pattern)).toBe(true);
    expect(create).toHaveBeenCalledWith(payload);
    expect(store.feedback?.message).toBe('¡Bien! Vas afianzando este patrón.');
    expect(store.feedback?.meta.retention_on_arrival).toBe(0.91);
    expect(store.feedback?.pattern.pattern_name).toBe('HashMap / HashSet');
  });

  it('maps validation errors to their fields', async () => {
    create.mockRejectedValue({
      response: {
        status: 422,
        data: { errors: { problem_id: ['El problema no pertenece a ese patrón.'] } },
      },
    });
    const store = useReportFormStore();

    expect(await store.submit(payload, pattern)).toBe(false);
    expect(store.fieldErrors.problem_id?.[0]).toBe('El problema no pertenece a ese patrón.');
    expect(store.feedback).toBeNull();
    expect(store.serviceUnavailable).toBe(false);
  });

  it('signals when the memory service is down', async () => {
    create.mockRejectedValue({
      response: {
        status: 503,
        data: { detail: 'No pudimos registrar tu reporte en este momento.' },
      },
    });
    const store = useReportFormStore();

    expect(await store.submit(payload, pattern)).toBe(false);
    expect(store.serviceUnavailable).toBe(true);
    expect(store.error).toBe('');
  });

  describe('preset problem', () => {
    it('loads the catalog problem the form opens with', async () => {
      const problem = { id: 1, problem_name: 'Two Sum', slug: 'two-sum', patterns: [pattern] };
      showProblem.mockResolvedValue({ data: { data: problem } });
      const store = useReportFormStore();

      await store.loadPresetProblem('two-sum');

      expect(showProblem).toHaveBeenCalledWith('two-sum');
      expect(store.presetProblem).toEqual(problem);
    });

    it('leaves the picker as usual when there is no problem or it no longer exists', async () => {
      showProblem.mockRejectedValue({ response: { status: 404, data: {} } });
      const store = useReportFormStore();

      await store.loadPresetProblem('');
      expect(showProblem).not.toHaveBeenCalled();

      await store.loadPresetProblem('gone');
      expect(store.presetProblem).toBeNull();
    });
  });
});

describe('problem search', () => {
  const list = vi.mocked(problemService.list);
  const response = (id: number) =>
    ({ data: { data: [{ id }], meta: { total: 1 } } }) as unknown as Awaited<
      ReturnType<typeof problemService.list>
    >;

  beforeEach(() => {
    setActivePinia(createPinia());
    vi.resetAllMocks();
    list.mockResolvedValue(response(1));
  });

  it('combines platform with other filters and keeps them when paging', async () => {
    const store = useReportFormStore();
    await store.searchProblems({
      platform: 'codeforces',
      problem_name: 'sum',
      difficulty: 'easy',
      pattern: 'hashmap-hashset',
    });
    await store.searchProblems({ page: 3 });
    expect(list).toHaveBeenLastCalledWith({
      platform: 'codeforces',
      problem_name: 'sum',
      difficulty: 'easy',
      pattern: 'hashmap-hashset',
      page: 3,
    });
    await store.searchProblems({ platform: 'cses' });
    expect(list).toHaveBeenLastCalledWith(expect.objectContaining({ platform: 'cses', page: 1 }));
    await store.searchProblems({ platform: '' });
    expect(list).toHaveBeenLastCalledWith(
      expect.objectContaining({ platform: undefined, page: 1 }),
    );
  });

  it('accepts empty results and recovers from a failed search with the same filters', async () => {
    const store = useReportFormStore();
    list.mockRejectedValueOnce(new Error('Offline'));
    await store.searchProblems({ platform: 'atcoder' });
    expect(store.problemsStatus).toBe('error');
    list.mockResolvedValueOnce({ data: { data: [] } } as unknown as Awaited<
      ReturnType<typeof problemService.list>
    >);
    await store.searchProblems();
    expect(store.problemsStatus).toBe('ok');
    expect(store.problems).toEqual([]);
    expect(list).toHaveBeenLastCalledWith(expect.objectContaining({ platform: 'atcoder' }));
  });

  it.each(['resolve', 'reject'] as const)(
    'ignores an older request that finishes with %s',
    async (outcome) => {
      let resolve!: (value: Awaited<ReturnType<typeof problemService.list>>) => void;
      let reject!: (reason: Error) => void;
      list.mockReturnValueOnce(
        new Promise((res, rej) => {
          resolve = res;
          reject = rej;
        }),
      );
      const store = useReportFormStore();
      const older = store.searchProblems({ platform: 'leetcode' });
      await store.searchProblems({ platform: 'cses' });
      if (outcome === 'resolve') resolve(response(99));
      else reject(new Error('Old failure'));
      await older;
      expect(store.problems).toEqual([{ id: 1 }]);
      expect(store.problemsMeta).toEqual({ total: 1 });
      expect(store.problemsStatus).toBe('ok');
      expect(store.problemFilters.platform).toBe('cses');
    },
  );

  it('does not restore account data after a store reset', async () => {
    let resolve!: (value: Awaited<ReturnType<typeof problemService.list>>) => void;
    list.mockReturnValueOnce(
      new Promise((res) => {
        resolve = res;
      }),
    );
    const store = useReportFormStore();
    const pending = store.searchProblems({ platform: 'cses' });
    store.$reset();
    resolve(response(99));
    await pending;
    expect(store.problems).toEqual([]);
    expect(store.problemsStatus).toBe('idle');
  });

  describe('drafts', () => {
    const fields = { result: 'solved', minutes: '12' } as ReportDraftFields;

    function signIn(id: number) {
      useAuthStore().user = { id } as User;
    }

    beforeEach(() => {
      sessionStorage.clear();
      signIn(1);
    });

    it('gives a draft back only to its account and starting point', () => {
      const store = useReportFormStore();
      store.saveDraft('hashmap-hashset||', fields);

      expect(store.takeDraft('hashmap-hashset||')).toEqual(fields);

      signIn(2);
      expect(store.takeDraft('hashmap-hashset||')).toBeNull();

      // Dropped on the way: the first account does not get it back either.
      signIn(1);
      expect(store.takeDraft('hashmap-hashset||')).toBeNull();
    });

    it('drops a draft left on another starting point', () => {
      const store = useReportFormStore();
      store.saveDraft('hashmap-hashset||', fields);

      expect(store.takeDraft('|two-sum|')).toBeNull();
      expect(store.takeDraft('hashmap-hashset||')).toBeNull();
    });

    it('discards the draft once the attempt is recorded, and keeps it when it is not', async () => {
      const store = useReportFormStore();
      store.saveDraft('', fields);
      create.mockRejectedValueOnce({ response: { status: 503, data: {} } });

      await store.submit(payload, pattern);
      expect(store.takeDraft('')).toEqual(fields);

      create.mockResolvedValueOnce({ data: { message: 'Intento registrado.', data: {}, meta: {} } });
      await store.submit(payload, pattern);
      expect(store.takeDraft('')).toBeNull();
    });
  });
});
