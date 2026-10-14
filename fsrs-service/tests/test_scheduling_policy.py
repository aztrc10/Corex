"""Corex's scheduling policy on top of FSRS (README, "Scheduling policy").

An attempt is a whole problem, not a flashcard: nothing is due within a day except a failed attempt,
which comes back 4 hours later; nothing is due more than 60 days out; and the memory itself
(stability, difficulty) is always the one FSRS computes.
"""

from datetime import datetime, timedelta, timezone

import pytest
from fsrs import Card, Rating, Scheduler, State

from app.engine import (
    FAILED_RETRY,
    LEARNING_STEPS,
    MAXIMUM_INTERVAL_DAYS,
    RELEARNING_STEPS,
    review,
)

NOW = datetime(2026, 10, 13, 18, 18, 0, tzinfo=timezone.utc)
ONE_DAY = timedelta(days=1)
CAP = timedelta(days=MAXIMUM_INTERVAL_DAYS)
SUCCESSES = ["hinted", "solved", "easy_solved"]


def _state(stability: float, days_since_review: float, phase: str = "review") -> dict:
    """A stored memory state, last reviewed `days_since_review` days before NOW."""
    return {
        "state": phase,
        "step": None if phase == "review" else 0,
        "stability": stability,
        "difficulty": 5.0,
        "due": NOW,
        "last_review": NOW - timedelta(days=days_since_review),
    }


# Every kind of pattern a report can land on, from a first attempt to one saved by an older version.
PATTERNS = {
    "new": None,
    "young": _state(2.3, 2),
    "mature": _state(46.0, 46),
    "past the cap": _state(400.0, 60),
    "overdue after a break": _state(10.0, 30),
    "legacy learning step": _state(2.3, 0.01, "learning"),
    "legacy relearning step": _state(2.9, 0.01, "relearning"),
}


def _review(
    result: str,
    state: dict | None,
    *,
    reviewed_at: datetime = NOW,
    enable_fuzzing: bool = False,
    due_cap: datetime | None = None,
) -> dict:
    return review(
        result=result,
        reviewed_at=reviewed_at,
        state=state,
        review_duration_ms=None,
        desired_retention=0.9,
        enable_fuzzing=enable_fuzzing,
        due_cap=due_cap,
    )


def _next_state(out: dict) -> dict:
    return {**out, "due": out["next_review_due"]}


@pytest.mark.parametrize("state", PATTERNS.values(), ids=PATTERNS.keys())
def test_a_failed_attempt_comes_back_four_hours_later(state):
    out = _review("failed", state)

    assert out["state"] == "review"
    assert out["step"] is None
    assert out["next_review_due"] == NOW + FAILED_RETRY
    assert out["natural_due"] is None


@pytest.mark.parametrize("state", PATTERNS.values(), ids=PATTERNS.keys())
@pytest.mark.parametrize("result", SUCCESSES)
def test_a_success_is_due_between_a_day_and_the_cap(result, state):
    out = _review(result, state)

    assert out["state"] == "review"
    assert out["step"] is None
    assert ONE_DAY <= out["next_review_due"] - NOW <= CAP


def test_fuzzing_never_breaks_the_policy():
    for _ in range(50):
        for state in PATTERNS.values():
            failed = _review("failed", state, enable_fuzzing=True)
            assert failed["next_review_due"] == NOW + FAILED_RETRY

            for result in SUCCESSES:
                out = _review(result, state, enable_fuzzing=True)
                assert ONE_DAY <= out["next_review_due"] - NOW <= CAP


@pytest.mark.parametrize("state", PATTERNS.values(), ids=PATTERNS.keys())
def test_the_failed_retry_moves_only_the_date(state):
    scheduler = Scheduler(
        learning_steps=LEARNING_STEPS,
        relearning_steps=RELEARNING_STEPS,
        maximum_interval=MAXIMUM_INTERVAL_DAYS,
        enable_fuzzing=False,
    )
    card = Card()
    if state is not None:
        card = Card(
            state=State[state["state"].capitalize()],
            step=state["step"],
            stability=state["stability"],
            difficulty=state["difficulty"],
            due=state["due"],
            last_review=state["last_review"],
        )
    expected, _log = scheduler.review_card(card, Rating.Again, NOW)

    out = _review("failed", state)

    assert out["stability"] == expected.stability
    assert out["difficulty"] == expected.difficulty
    # FSRS alone would have waited a day or more: the retry is what brings it forward.
    assert expected.due - NOW >= ONE_DAY


def test_the_cap_holds_however_stable_the_pattern_grows():
    out = _review("easy_solved", PATTERNS["past the cap"])

    assert out["next_review_due"] - NOW == CAP
    assert out["stability"] > MAXIMUM_INTERVAL_DAYS  # the memory keeps growing past the cap


def test_repeated_hinted_reviews_keep_spacing_out():
    state, reviewed_at, intervals = None, NOW, []
    for _ in range(5):
        out = _review("hinted", state, reviewed_at=reviewed_at)
        intervals.append(out["next_review_due"] - reviewed_at)
        state, reviewed_at = _next_state(out), out["next_review_due"]

    assert intervals[0] == ONE_DAY
    assert intervals == sorted(intervals) and len(set(intervals)) == len(intervals)


def test_repeated_failures_keep_coming_back_four_hours_later():
    state, reviewed_at, stabilities = None, NOW, []
    for _ in range(4):
        out = _review("failed", state, reviewed_at=reviewed_at)
        assert out["next_review_due"] == reviewed_at + FAILED_RETRY
        stabilities.append(out["stability"])
        state, reviewed_at = _next_state(out), out["next_review_due"]

    # Each failure weakens the memory a little more, without ever reaching zero.
    assert stabilities == sorted(stabilities, reverse=True)
    assert len(set(stabilities)) == len(stabilities)
    assert stabilities[-1] > 0


def test_a_same_day_retry_after_a_failure_waits_a_day():
    failed = _review("failed", None)
    retry_at = failed["next_review_due"]

    retry = _review("solved", _next_state(failed), reviewed_at=retry_at)

    assert retry["stability"] >= failed["stability"]
    assert retry["next_review_due"] - retry_at >= ONE_DAY


def test_returning_after_a_break():
    away = PATTERNS["overdue after a break"]

    failed = _review("failed", away)
    solved = _review("solved", away)

    assert failed["retrievability_before"] < 0.9  # it has been fading while the user was away
    assert failed["next_review_due"] == NOW + FAILED_RETRY
    assert solved["stability"] > away["stability"]
    assert ONE_DAY <= solved["next_review_due"] - NOW <= CAP


def test_remembering_after_a_longer_wait_counts_for_more():
    on_time = _review("solved", _state(10.0, 10))
    late = _review("solved", _state(10.0, 30))

    assert late["stability"] > on_time["stability"]


def test_an_interview_cap_before_the_retry_wins():
    cap = NOW + timedelta(hours=1)

    out = _review("failed", None, due_cap=cap)

    assert out["next_review_due"] == cap
    assert out["natural_due"] == NOW + FAILED_RETRY


def test_an_interview_cap_after_the_retry_changes_nothing():
    out = _review("failed", None, due_cap=NOW + ONE_DAY)

    assert out["next_review_due"] == NOW + FAILED_RETRY
    assert out["natural_due"] is None


@pytest.mark.parametrize("step", [0, 1])
@pytest.mark.parametrize("result", SUCCESSES)
def test_a_legacy_learning_card_graduates_on_any_success(result, step):
    legacy = {**_state(2.3, 0.01, "learning"), "step": step}

    out = _review(result, legacy)

    assert out["state"] == "review"
    assert out["step"] is None
    assert out["next_review_due"] - NOW >= ONE_DAY
