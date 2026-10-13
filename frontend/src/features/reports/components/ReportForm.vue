<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, reactive, ref, toRefs, watch } from 'vue';

import AlertMessage from '@/shared/components/feedback/AlertMessage.vue';
import BaseButton from '@/shared/components/ui/BaseButton.vue';
import BaseInput from '@/shared/components/ui/BaseInput.vue';
import BaseRadioCards from '@/shared/components/ui/BaseRadioCards.vue';
import BaseSelect from '@/shared/components/ui/BaseSelect.vue';
import DifficultyBadge from '@/shared/components/ui/DifficultyBadge.vue';
import TierChip from '@/shared/components/ui/TierChip.vue';
import type { RadioCardOption, SelectOption } from '@/shared/components/ui/types';
import { formatDayMonthTime } from '@/shared/utils/date';
import { clock, plural } from '@/shared/utils/format';
import {
  DIFFICULTY_LABEL,
  openProblemLabel,
  PLATFORM_LABEL,
  RESULT_LABEL,
} from '@/shared/utils/memory';
import { revealStart } from '@/shared/utils/reveal';
import { useProblemLookupStore } from '@/features/problems/stores/problemLookupStore';
import OutsideProblemFields from '@/features/reports/components/OutsideProblemFields.vue';
import ProblemPicker from '@/features/reports/components/ProblemPicker.vue';
import { useReportFormStore } from '@/features/reports/stores/reportFormStore';
import { useReportsStore } from '@/features/reports/stores/reportsStore';
import type {
  ProblemOption,
  ReportDraftFields,
  ReportPayload,
} from '@/features/reports/types/reports';
import { digitsOnly, durationError, toReviewDuration } from '@/features/reports/utils/duration';
import type { PatternSummary, ReportResult } from 'types/memory';

const props = withDefaults(
  defineProps<{
    /** Pre-selected problem; step 01 collapses into a summary the user can still undo. */
    suggestedProblem?: ProblemOption | null;
    /**
     * The pattern being practised, when the caller already knows it — the roadmap's "Practicar"
     * and the guided review both do. It settles step 02 outright instead of asking again.
     */
    lockedPattern?: PatternSummary | null;
    /**
     * A judge link to report outside the catalog; the form opens in that mode with the link filled
     * in and looked up. Set by the problem catalog's link lookup.
     */
    presetUrl?: string;
    /**
     * `review` is one step of the guided review: the pattern is fixed (no "Cambiar", an attempt under
     * another one would leave the step unreviewed), the suggested problem is the task to open and
     * solve, and the side summary goes, since the review card above already names everything.
     */
    mode?: 'full' | 'review';
    /**
     * Where the page opened the form, by its presets. When given, what the user fills in is kept
     * as a draft for that starting point and brought back if they leave and return.
     */
    draftContext?: string | null;
  }>(),
  { suggestedProblem: null, lockedPattern: null, presetUrl: '', mode: 'full', draftContext: null },
);

const emit = defineEmits<{ cancel: []; skip: [] }>();

const isReview = computed(() => props.mode === 'review');

const form = useReportFormStore();
const lookup = useProblemLookupStore();
const reports = useReportsStore();

const RESULT_OPTIONS: RadioCardOption[] = [
  {
    value: 'easy_solved',
    label: RESULT_LABEL.easy_solved,
    description: 'Salió sin problema',
    icon: 'bi-emoji-smile',
  },
  {
    value: 'solved',
    label: RESULT_LABEL.solved,
    description: 'Con esfuerzo, pero solo',
    icon: 'bi-check-lg',
  },
  {
    value: 'hinted',
    label: RESULT_LABEL.hinted,
    description: 'Necesitaste ayuda',
    icon: 'bi-lightbulb',
  },
  { value: 'failed', label: RESULT_LABEL.failed, description: 'No lo sacaste', icon: 'bi-x-lg' },
];

function blankFields(): ReportDraftFields {
  return {
    problem: null,
    problemSettled: false,
    pattern: null,
    patternId: null,
    result: null,
    minutes: '',
    seconds: '',
    outside: false,
    outsideUrl: '',
    outsideTitle: '',
    outsideRating: '',
    outsidePatternId: null,
  };
}

const draft = props.draftContext === null ? null : form.takeDraft(props.draftContext);
/** Everything the user fills in, in one place: it is what a draft keeps and brings back. */
const fields = reactive<ReportDraftFields>(draft ?? blankFields());
const {
  problem,
  patternId,
  /**
   * The settled pattern. While it holds a value the form stops asking which pattern was practised:
   * step 02 disappears, the catalogue narrows to that pattern and the later steps renumber.
   */
  pattern,
  result,
  minutes,
  seconds,
  /**
   * Step 01 shows the problem as settled, a summary instead of the list: the caller's suggestion,
   * or a pick. "Elegir otro problema" brings the list back.
   */
  problemSettled,
  /**
   * The problem is not in the catalog: step 01 asks for its judge link and/or its name instead, and
   * step 02 offers every pattern, since there are no catalog links to narrow them.
   */
  outside,
  outsideUrl,
  /** Only what the user typed; the name a recognized link gives is a placeholder, never sent. */
  outsideTitle,
  /** Typed as text; sent only for a Codeforces or AtCoder problem outside the catalog. */
  outsideRating,
  outsidePatternId,
} = toRefs(fields);
/** The form shows a draft from an earlier visit; the presets wait until it is discarded. */
const fromDraft = ref(draft !== null);

// The attempt is stamped by the API when it arrives; this only tells the user which day it counts for.
const now = new Date();

/**
 * A settled pattern the problem does not belong to is let go, so step 02 comes back and asks: the
 * attempt must never count under a pattern other than the one on screen.
 */
function selectProblem(next: ProblemOption) {
  const locked = pattern.value;
  if (locked && !next.patterns.some((option) => option.id === locked.id)) pattern.value = null;

  problem.value = next;
  patternId.value = patternFor(next);
}

const problemSummary = ref<HTMLElement | null>(null);
const patternHeading = ref<HTMLElement | null>(null);
const resultHeading = ref<HTMLElement | null>(null);

/**
 * A pick from the list settles step 01 into its summary, so the list stops pushing the remaining
 * steps down the screen, and focus moves on to the next question.
 */
async function pickProblem(next: ProblemOption) {
  selectProblem(next);
  problemSettled.value = true;
  await nextTick();
  revealStart(problemSummary.value);
  (steps.value.pattern ? patternHeading : resultHeading).value?.focus({ preventScroll: true });
}

/**
 * Which pattern a freshly picked problem counts under. A settled pattern answers it outright —
 * `selectProblem` only keeps one the problem belongs to — and failing that, a problem belonging to
 * a single pattern needs no choice either.
 */
function patternFor(next: ProblemOption): number | null {
  if (pattern.value) return pattern.value.id;

  return next.patterns.length === 1 ? next.patterns[0]!.id : null;
}

const LOOKUP_DELAY_MS = 400;
let lookupTimer: ReturnType<typeof setTimeout> | undefined;

/** Stops the pending lookup and forgets the last answer, which lives in the store. */
function forgetLookup() {
  clearTimeout(lookupTimer);
  lookup.clear();
}

// An answer left over from an earlier form must never show, or count, for this one.
function goOutside() {
  outside.value = true;
  problemSettled.value = false;
  problem.value = null;
  patternId.value = null;
  forgetLookup();
}

function backToCatalog() {
  outside.value = false;
  outsideUrl.value = '';
  outsideTitle.value = '';
  outsideRating.value = '';
  forgetLookup();
}

/** The pasted link is a catalog problem: report it as one, with its catalog patterns. */
function useCatalogProblem(next: ProblemOption) {
  backToCatalog();
  selectProblem(next);
  problemSettled.value = true;
}

// Waits for the user to stop typing before asking what the link is. The answer for the previous
// link is dropped right away, so it never enables the button for, or gets sent as, the new one.
watch(outsideUrl, (url) => {
  forgetLookup();
  if (!url.trim()) return;

  lookupTimer = setTimeout(() => lookup.run(url), LOOKUP_DELAY_MS);
});

onBeforeUnmount(forgetLookup);

// Opening with a link starts outside the catalog with that link.
function adoptPresetUrl(url: string) {
  if (!url) return;

  goOutside();
  outsideUrl.value = url;
}

// Seeding only: the pages issue their own first search, so this must stay free of side effects.
function adoptLockedPattern(next: PatternSummary | null) {
  pattern.value = next;
}

// Adopt a suggestion handed in from outside, and re-adopt it when the caller moves to another one.
function adoptSuggestion(next: ProblemOption | null) {
  if (!next) return;

  selectProblem(next);
  problemSettled.value = true;
}

// A restored draft already holds what the presets set, plus whatever the user changed after; they
// apply again only once it is discarded.
watch(() => props.presetUrl, (url) => !fromDraft.value && adoptPresetUrl(url), {
  immediate: true,
});
watch(() => props.lockedPattern, (next) => !fromDraft.value && adoptLockedPattern(next), {
  immediate: true,
});
watch(() => props.suggestedProblem, (next) => !fromDraft.value && adoptSuggestion(next), {
  immediate: true,
});

// A link outside the catalog only counts once recognized, and a restored one was never looked up.
if (draft?.outside && draft.outsideUrl.trim()) lookup.run(draft.outsideUrl);

/** Worth a draft once the user put in something the page would not set up again by itself. */
const hasInput = computed(
  () =>
    result.value !== null ||
    minutes.value !== '' ||
    seconds.value !== '' ||
    outsideTitle.value.trim() !== '' ||
    outsideRating.value !== '' ||
    outsidePatternId.value !== null ||
    (problem.value !== null && problem.value.id !== props.suggestedProblem?.id) ||
    (outside.value && outsideUrl.value !== props.presetUrl),
);

const draftContext = props.draftContext;
if (draftContext !== null) {
  watch(
    fields,
    () => (hasInput.value ? form.saveDraft(draftContext, { ...fields }) : form.discardDraft()),
    { deep: true },
  );
}

/** Back to what the page opened the form with. */
function discardDraft() {
  form.discardDraft();
  fromDraft.value = false;
  Object.assign(fields, blankFields());
  adoptPresetUrl(props.presetUrl);
  adoptLockedPattern(props.lockedPattern);
  adoptSuggestion(props.suggestedProblem);
}

function cancel() {
  form.discardDraft();
  emit('cancel');
}

/**
 * Swap the problem without losing the pattern. Someone asking for another problem wants a sibling
 * of the same pattern; dropping the pattern too is what used to dump them in the whole catalogue.
 */
function chooseAnotherProblem() {
  problemSettled.value = false;
  problem.value = null;
  patternId.value = null;
  form.searchProblems({
    pattern: pattern.value?.slug ?? '',
    problem_name: '',
    difficulty: '',
    page: 1,
  });
}

/**
 * Release the settled pattern, bringing step 02 back. The chosen problem stays, so "right problem,
 * wrong pattern" costs one click and nothing typed into steps 03 and 04 is lost.
 */
function unlockPattern() {
  pattern.value = null;
  problemSettled.value = false;
  form.searchProblems({ pattern: '', page: 1 });
}

/** Step numbers close up when the pattern step is gone, so the headings never skip a number. */
const steps = computed(() =>
  pattern.value
    ? { pattern: null, result: '02', duration: '03' }
    : { pattern: '02', result: '03', duration: '04' },
);

const patternOptions = computed<RadioCardOption[]>(
  () =>
    problem.value?.patterns.map((pattern) => ({
      value: pattern.id,
      label: pattern.pattern_name,
      meta: `Tier ${pattern.tier}`,
    })) ?? [],
);

/** Every pattern, by tier, for a problem outside the catalog. */
const allPatternOptions = computed<SelectOption[]>(() =>
  reports.patternOptions.map((option) => ({
    value: option.id,
    label: `T${option.tier} · ${option.pattern_name}`,
  })),
);

const selectedPattern = computed(() => {
  if (outside.value) {
    return (
      pattern.value ??
      reports.patternOptions.find((option) => option.id === outsidePatternId.value) ??
      null
    );
  }

  return problem.value?.patterns.find((option) => option.id === patternId.value) ?? null;
});

/**
 * Outside the catalog a link must be recognized before it counts; without a link, the name is
 * the problem.
 */
const outsideProblemReady = computed(() =>
  outsideUrl.value.trim() ? lookup.status === 'ok' : outsideTitle.value.trim() !== '',
);

/** The name the summary shows for the attempt, wherever the problem comes from. */
const problemName = computed(() =>
  outside.value
    ? outsideTitle.value.trim() || lookup.result?.suggested_name || null
    : (problem.value?.problem_name ?? null),
);

const problemPlatform = computed(() =>
  outside.value ? lookup.result?.platform : problem.value?.platform,
);

/** The rating field shows, and counts, only for a judge that rates problems and one outside the catalog. */
const ratingAsked = computed(
  () =>
    outside.value &&
    lookup.status === 'ok' &&
    !lookup.result?.problem &&
    (lookup.result?.platform === 'codeforces' || lookup.result?.platform === 'atcoder'),
);

/** The rating typed, as a number, when the field is shown and filled; 'invalid' when it is not one. */
const outsideRatingValue = computed<number | null | 'invalid'>(() => {
  const raw = outsideRating.value.trim();
  if (!ratingAsked.value || raw === '') return null;

  const value = Number(raw);

  return Number.isInteger(value) && value >= 0 && value <= 4000 ? value : 'invalid';
});

/** Names the judge when there is one; a link to any other site just opens the problem. */
const openText = computed(() =>
  problemPlatform.value && problemPlatform.value !== 'other'
    ? `Abrir en ${PLATFORM_LABEL[problemPlatform.value]}`
    : 'Abrir problema',
);

/** The summary's difficulty: the catalog's, with the judge's rating, or the rating typed for one outside. */
const difficultySummary = computed(() => {
  if (outside.value) {
    return typeof outsideRatingValue.value === 'number' ? `Rating ${outsideRatingValue.value}` : '—';
  }
  if (!problem.value?.difficulty) return '—';

  const label = DIFFICULTY_LABEL[problem.value.difficulty];

  return problem.value.rating ? `${label} · ${problem.value.rating}` : label;
});

const durationProblem = computed(() => durationError(seconds.value));

const reviewDuration = computed(() =>
  durationProblem.value ? null : toReviewDuration(minutes.value, seconds.value),
);

const canSubmit = computed(
  () =>
    (outside.value ? outsideProblemReady.value : problem.value !== null) &&
    outsideRatingValue.value !== 'invalid' &&
    selectedPattern.value !== null &&
    result.value !== null &&
    !durationProblem.value,
);

/** What to do about the first validation error, by the field the API attached it to. */
const errorHint = computed<Record<string, string>>(() => ({
  problem_id: 'Revisa el problema elegido en el paso 01.',
  problem_url: 'Revisa el link del paso 01.',
  problem_title: 'Revisa el nombre del problema del paso 01.',
  problem_rating: 'Revisa el rating del problema del paso 01.',
  pattern_id: `Elige uno de los patrones del paso ${steps.value.pattern ?? '02'}.`,
  result: `Marca cómo te fue en el paso ${steps.value.result}.`,
  review_duration: `Revisa la duración del paso ${steps.value.duration}.`,
}));

const firstError = computed(() => {
  const [field, messages] = Object.entries(form.fieldErrors)[0] ?? [];
  if (!field || !messages?.[0]) return null;

  return { message: messages[0], hint: errorHint.value[field] ?? '' };
});

/** Blocks anything but digits as it is typed; pasted text is cleaned by `digitsOnly`. */
function allowDigitsOnly(event: InputEvent) {
  if (event.data && /\D/.test(event.data)) event.preventDefault();
}

function fieldError(field: string): string {
  return form.fieldErrors[field]?.[0] ?? '';
}

/**
 * A catalog problem goes by id; one outside it by the link the API rebuilt (never the one typed)
 * and/or the name the user wrote.
 */
function problemFields(): Pick<
  ReportPayload,
  'problem_id' | 'problem_url' | 'problem_title' | 'problem_rating'
> {
  if (!outside.value) return { problem_id: problem.value?.id };

  const title = outsideTitle.value.trim();
  const rating = outsideRatingValue.value;

  return {
    ...(lookup.result ? { problem_url: lookup.result.url } : {}),
    ...(title ? { problem_title: title } : {}),
    ...(typeof rating === 'number' ? { problem_rating: rating } : {}),
  };
}

function submit() {
  if (!canSubmit.value || !selectedPattern.value || !result.value) return;

  form.submit(
    {
      ...problemFields(),
      pattern_id: selectedPattern.value.id,
      result: result.value,
      review_duration: reviewDuration.value,
    },
    selectedPattern.value,
  );
}
</script>

<template>
  <form
    class="grid items-start gap-5"
    :class="isReview ? '' : 'lg:grid-cols-[minmax(0,1fr)_18.75rem]'"
    novalidate
    @submit.prevent="submit"
  >
    <div class="flex min-w-0 flex-col gap-4">
      <AlertMessage v-if="fromDraft" variant="info" icon="bi-arrow-counterclockwise">
        <span class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
          Recuperamos el intento que dejaste a medias.
          <button
            type="button"
            class="font-semibold hover:underline max-sm:touch-target"
            @click="discardDraft"
          >
            Descartar
          </button>
        </span>
      </AlertMessage>

      <!-- Not a numbered step: the pattern is already settled, so it reads as context for the
           ones that remain. "Cambiar" is the way back if it was settled wrongly. -->
      <section
        v-if="pattern && !isReview"
        class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-hairline bg-surface card-depth px-4 py-3"
        aria-labelledby="locked-pattern-label"
      >
        <span id="locked-pattern-label" class="field-label">Patrón</span>
        <span class="flex min-w-0 items-center gap-2">
          <TierChip :tier="pattern.tier" />
          <span class="truncate text-sm font-semibold">{{ pattern.pattern_name }}</span>
        </span>
        <BaseButton class="ml-auto" variant="ghost" size="sm" @click="unlockPattern">
          Cambiar
        </BaseButton>
      </section>

      <OutsideProblemFields
        v-if="outside"
        :url="outsideUrl"
        :title="outsideTitle"
        :lookup="lookup.result"
        :lookup-status="lookup.status"
        :lookup-error="lookup.error"
        :url-error="fieldError('problem_url')"
        :title-error="fieldError('problem_title')"
        :rating="outsideRating"
        :rating-error="
          outsideRatingValue === 'invalid'
            ? 'Escribe un número entero entre 0 y 4000.'
            : fieldError('problem_rating')
        "
        @update:url="outsideUrl = $event"
        @update:title="outsideTitle = $event"
        @update:rating="outsideRating = $event"
        @use-catalog-problem="useCatalogProblem"
      />

      <section
        v-else-if="problemSettled && problem"
        ref="problemSummary"
        class="scroll-mt-header rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
        aria-labelledby="problem-step"
      >
        <div class="flex flex-wrap items-baseline justify-between gap-3">
          <h2 id="problem-step" class="flex items-baseline gap-2 text-sm font-semibold">
            <span class="tabular font-mono text-xs text-on-surface-variant">01</span>
            {{ isReview ? 'Resuelve este problema' : 'Problema elegido' }}
          </h2>
          <BaseButton variant="ghost" size="sm" @click="chooseAnotherProblem">
            Elegir otro problema
          </BaseButton>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-3">
          <span class="text-sm font-semibold">{{ problem.problem_name }}</span>
          <DifficultyBadge
            v-if="problem.difficulty"
            :difficulty="problem.difficulty"
            shape="pill"
          />
        </div>
        <!-- In the review the problem is the task, so its link is the step's first move. -->
        <a
          v-if="isReview && problem.url"
          :href="problem.url"
          target="_blank"
          rel="noopener noreferrer"
          class="mt-3 inline-flex h-11 items-center gap-2 rounded-md border border-hairline bg-canvas px-4 text-ui font-medium text-primary-accent transition-[border-color,background-color] duration-150 hover:border-hairline-hover active:bg-surface-2 sm:h-9"
          :aria-label="openProblemLabel(problem.problem_name, problemPlatform ?? null)"
        >
          {{ openText }}
          <i class="bi bi-box-arrow-up-right text-xs" aria-hidden="true" />
        </a>
        <p v-if="fieldError('problem_id')" class="mt-2 text-xs text-danger">
          {{ fieldError('problem_id') }}
        </p>
      </section>

      <ProblemPicker
        v-else
        data-tour="report-form"
        :problems="form.problems"
        :meta="form.problemsMeta"
        :filters="form.problemFilters"
        :pattern-options="reports.patternOptions"
        :locked-pattern="pattern"
        :status="form.problemsStatus"
        :selected-id="problem?.id ?? null"
        :error="fieldError('problem_id')"
        @select="pickProblem"
        @search="form.searchProblems($event)"
        @outside="goOutside"
      />

      <section
        v-if="steps.pattern"
        class="rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
        aria-labelledby="pattern-step"
      >
        <div class="flex items-baseline justify-between gap-3">
          <h2
            id="pattern-step"
            ref="patternHeading"
            tabindex="-1"
            class="flex items-baseline gap-2 text-sm font-semibold outline-none"
          >
            <span class="tabular font-mono text-xs text-on-surface-variant">{{
              steps.pattern
            }}</span>
            ¿Bajo qué patrón lo practicaste?
          </h2>
          <span v-if="problem && !outside" class="text-xs text-on-surface-variant">
            Este problema tiene {{ problem.patterns.length }}
            {{ plural(problem.patterns.length, 'patrón', 'patrones') }}
          </span>
        </div>
        <div v-if="outside" class="mt-3 sm:max-w-sm">
          <BaseSelect
            id="report-outside-pattern"
            label="Patrón"
            placeholder="Elige el patrón"
            hint="La técnica con la que lo resolviste; es la que se agenda para repaso."
            :options="allPatternOptions"
            :model-value="outsidePatternId ?? ''"
            :error="fieldError('pattern_id')"
            @update:model-value="outsidePatternId = Number($event) || null"
          />
        </div>
        <p v-else-if="!problem" class="mt-3 text-xs text-on-surface-variant">
          Primero elige un problema.
        </p>
        <BaseRadioCards
          v-else
          class="mt-3"
          label="Patrón"
          :options="patternOptions"
          :model-value="patternId"
          :error="fieldError('pattern_id')"
          @update:model-value="patternId = Number($event)"
        />
      </section>

      <div class="grid items-start gap-4 md:grid-cols-[minmax(0,1fr)_15.625rem]">
        <section
          class="rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
          aria-labelledby="result-step"
        >
          <h2
            id="result-step"
            ref="resultHeading"
            tabindex="-1"
            class="flex items-baseline gap-2 text-sm font-semibold outline-none"
          >
            <span class="tabular font-mono text-xs text-on-surface-variant">{{
              steps.result
            }}</span>
            ¿Cómo te fue?
            <span class="text-xs font-normal text-danger">Obligatorio</span>
          </h2>
          <BaseRadioCards
            class="mt-3"
            label="Resultado"
            layout="stacked"
            :columns="4"
            :options="RESULT_OPTIONS"
            :model-value="result"
            :error="fieldError('result')"
            @update:model-value="result = $event as ReportResult"
          />
        </section>

        <section
          class="rounded-lg border border-hairline bg-surface card-depth px-4 py-4"
          aria-labelledby="duration-step"
        >
          <h2 id="duration-step" class="flex items-baseline gap-2 text-sm font-semibold">
            <span class="tabular font-mono text-xs text-on-surface-variant">{{
              steps.duration
            }}</span>
            Duración
            <span class="text-xs font-normal text-on-surface-variant">Opcional</span>
          </h2>
          <div class="mt-3 flex items-end gap-2">
            <BaseInput
              id="report-minutes"
              :model-value="minutes"
              type="text"
              label="Min"
              placeholder="00"
              inputmode="numeric"
              maxlength="3"
              mono
              @beforeinput="allowDigitsOnly"
              @update:model-value="minutes = digitsOnly($event)"
            />
            <span class="pb-3 font-mono text-on-surface-variant" aria-hidden="true">:</span>
            <BaseInput
              id="report-seconds"
              :model-value="seconds"
              type="text"
              label="Seg"
              placeholder="00"
              inputmode="numeric"
              maxlength="2"
              mono
              @beforeinput="allowDigitsOnly"
              @update:model-value="seconds = digitsOnly($event)"
            />
          </div>
          <p
            class="mt-2 text-xs"
            :class="
              durationProblem || fieldError('review_duration')
                ? 'text-danger'
                : 'text-on-surface-variant'
            "
          >
            {{
              durationProblem ||
              fieldError('review_duration') ||
              'Déjalo vacío si no lo cronometraste.'
            }}
          </p>
        </section>
      </div>

      <!-- Kept in the form column: in the aside these land after the submit button on phones. -->
      <div
        v-if="firstError"
        role="alert"
        class="flex gap-3 rounded-lg border border-danger/40 bg-danger/8 px-4 py-3"
      >
        <i class="bi bi-exclamation-triangle-fill mt-0.5 text-ui text-danger" aria-hidden="true" />
        <div>
          <p class="text-xs font-semibold text-danger">{{ firstError.message }}</p>
          <p v-if="firstError.hint" class="mt-1 text-xs text-on-surface-variant">
            {{ firstError.hint }}
          </p>
        </div>
      </div>

      <div
        v-if="form.serviceUnavailable"
        role="alert"
        class="flex gap-3 rounded-lg border border-hairline bg-surface card-depth px-4 py-3"
      >
        <i class="bi bi-wifi-off mt-0.5 text-ui text-on-surface-variant" aria-hidden="true" />
        <div>
          <p class="text-xs font-semibold">No se guardó nada, inténtalo de nuevo</p>
          <p class="mt-1 text-xs text-on-surface-variant">
            El servicio no está disponible ahora mismo. Tu intento sigue en el formulario.
          </p>
          <BaseButton
            class="mt-3"
            variant="ghost"
            size="sm"
            icon="bi-arrow-clockwise"
            icon-position="leading"
            :loading="form.saving"
            @click="submit"
          >
            Reintentar
          </BaseButton>
        </div>
      </div>

      <AlertMessage v-if="form.error" :message="form.error" icon="bi-exclamation-octagon" />

      <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-xs text-on-surface-variant">
          Se guardará como intento de hoy,
          <span class="tabular font-mono">{{ formatDayMonthTime(now) }}</span
          >.
        </p>
        <div class="flex items-center gap-3">
          <BaseButton v-if="isReview" variant="ghost" @click="emit('skip')">Saltar patrón</BaseButton>
          <BaseButton v-else variant="ghost" @click="cancel">Cancelar</BaseButton>
          <BaseButton
            type="submit"
            icon="bi-check2"
            icon-position="leading"
            :loading="form.saving"
            :disabled="!canSubmit"
          >
            Registrar intento
          </BaseButton>
        </div>
      </div>
    </div>

    <!-- Beside the form on wide screens. Stacked on a phone it would land after the submit button,
         repeating what the steps above already show. -->
    <aside v-if="!isReview" class="flex flex-col gap-4 max-lg:hidden lg:sticky lg:top-6">
      <section class="flex flex-col gap-3 rounded-lg border border-hairline bg-surface card-depth px-4 py-4">
        <h2 class="field-label">Tu intento</h2>
        <p class="text-sm leading-snug font-semibold">
          {{ problemName ?? 'Sin problema elegido' }}
        </p>
        <dl class="flex flex-col gap-2 text-xs">
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Plataforma</dt>
            <dd class="text-right">
              {{ problemPlatform ? PLATFORM_LABEL[problemPlatform] : '—' }}
            </dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Dificultad</dt>
            <dd class="tabular">{{ difficultySummary }}</dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Patrón</dt>
            <dd class="text-right" :class="selectedPattern ? '' : 'text-on-surface-variant'">
              {{ selectedPattern?.pattern_name ?? 'Sin elegir' }}
            </dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Resultado</dt>
            <dd :class="result ? '' : 'text-on-surface-variant'">
              {{ result ? RESULT_LABEL[result] : 'Sin elegir' }}
            </dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-on-surface-variant">Duración</dt>
            <dd class="tabular font-mono">{{ clock(reviewDuration) }}</dd>
          </div>
        </dl>
      </section>
    </aside>
  </form>
</template>
