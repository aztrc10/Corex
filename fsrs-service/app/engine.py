"""The only place that talks to the FSRS algorithm.

Everything here is plain Python (no FastAPI), so it can be unit-tested directly.
The flow is always the same:

    1. translate the Corex result ("solved") into an FSRS Rating (Good),
    2. rebuild the pattern's FSRS Card from the state Laravel sent,
    3. let FSRS compute the new Card,
    4. hand back a plain dict Laravel can store.
"""

from datetime import datetime, timedelta, timezone

from fsrs import Card, Rating, Scheduler, State

# Corex vocabulary -> FSRS rating. This mapping is the "meaning" of each result.
RESULT_TO_RATING: dict[str, Rating] = {
    "failed": Rating.Again,  # 1 - didn't get it
    "hinted": Rating.Hard,  # 2 - solved it with help
    "solved": Rating.Good,  # 3 - solved it
    "easy_solved": Rating.Easy,  # 4 - solved it easily
}

# An attempt is a whole problem, not a flashcard: no minute-long steps, so FSRS sets every interval
# from stability, one day at least.
LEARNING_STEPS: tuple = ()
RELEARNING_STEPS: tuple = ()

# Keeps a mastered pattern in rotation: it comes back within two months, however stable it grows.
MAXIMUM_INTERVAL_DAYS = 60

# A failed pattern comes back the same day, once the solution has had time to settle.
FAILED_RETRY = timedelta(hours=4)

# Our string state names <-> FSRS State enum.
_STATE_BY_NAME: dict[str, State] = {
    "learning": State.Learning,
    "review": State.Review,
    "relearning": State.Relearning,
}


def _as_utc(moment: datetime) -> datetime:
    """Return the same instant in UTC (FSRS requires timezone-aware UTC datetimes)."""
    if moment.tzinfo is None:
        return moment.replace(tzinfo=timezone.utc)  # naive: assume it was UTC
    return moment.astimezone(timezone.utc)  # aware: convert to the same instant in UTC


def _build_card(state: dict | None) -> Card:
    """Rebuild the FSRS Card from the stored state, or a brand-new one on first review."""
    if state is None:
        return Card()  # FSRS sets the initial memory state by itself

    return Card(
        state=_STATE_BY_NAME[state["state"]],
        step=state["step"],
        stability=state["stability"],
        difficulty=state["difficulty"],
        due=_as_utc(state["due"]),
        last_review=_as_utc(state["last_review"]) if state["last_review"] else None,
    )


def _serialize(
    card: Card,
    retrievability: float,
    retrievability_before: float | None,
    natural_due: datetime | None,
) -> dict:
    """Turn an FSRS Card back into the plain shape Laravel expects."""
    return {
        "state": card.state.name.lower(),  # State.Review -> "review"
        "step": card.step,
        "stability": card.stability,
        "difficulty": card.difficulty,
        "next_review_due": card.due,
        "last_review": card.last_review,
        "retrievability": retrievability,
        # How well the pattern was retained on arrival (before this review). None on a first review,
        # since there was no prior memory. This is the honest "how am I doing" signal.
        "retrievability_before": retrievability_before,
        # The due date FSRS gave before a cap moved it earlier; None when no cap applied.
        "natural_due": natural_due,
    }


def review(
    *,
    result: str,
    reviewed_at: datetime,
    state: dict | None,
    review_duration_ms: int | None,
    desired_retention: float,
    enable_fuzzing: bool,
    due_cap: datetime | None = None,
) -> dict:
    """Apply one review to a pattern and return its new memory state.

    `due_cap` is the latest moment the next review may land (e.g. before an interview). Only the due
    date moves: stability and difficulty stay as FSRS computed them, since the next review is
    measured from `last_review`, so reviewing earlier than planned is still a valid review.
    """
    scheduler = Scheduler(
        desired_retention=desired_retention,
        learning_steps=LEARNING_STEPS,
        relearning_steps=RELEARNING_STEPS,
        maximum_interval=MAXIMUM_INTERVAL_DAYS,
        enable_fuzzing=enable_fuzzing,
    )

    card = _build_card(state)
    reviewed_at = _as_utc(reviewed_at)

    # How likely the user was to recall the pattern at this moment, measured on the
    # incoming card BEFORE applying the review. None when there is no prior state.
    retrievability_before = (
        scheduler.get_card_retrievability(card, reviewed_at) if state is not None else None
    )

    # The heart of it: FSRS computes the new Card from the rating.
    card, _log = scheduler.review_card(
        card,
        RESULT_TO_RATING[result],
        reviewed_at,
        review_duration_ms,
    )

    retrievability = scheduler.get_card_retrievability(card, reviewed_at)

    # FSRS never schedules under a day, so this only brings the retry forward; stability stays as
    # computed, since the next review is measured from `last_review`.
    if result == "failed":
        card.due = reviewed_at + FAILED_RETRY

    # A cap already behind the review cannot hold it: the review keeps the date FSRS gave.
    natural_due = None
    if due_cap is not None:
        due_cap = _as_utc(due_cap)
        if reviewed_at < due_cap < card.due:
            natural_due = card.due
            card.due = due_cap

    return _serialize(card, retrievability, retrievability_before, natural_due)
