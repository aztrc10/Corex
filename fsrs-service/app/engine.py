"""The only place that talks to the FSRS algorithm.

Everything here is plain Python (no FastAPI), so it can be unit-tested directly.
The flow is always the same:

    1. translate the Corex result ("solved") into an FSRS Rating (Good),
    2. rebuild the pattern's FSRS Card from the state Laravel sent,
    3. let FSRS compute the new Card,
    4. hand back a plain dict Laravel can store.
"""

from datetime import datetime, timezone

from fsrs import Card, Rating, Scheduler, State

# Corex vocabulary -> FSRS rating. This mapping is the "meaning" of each result.
RESULT_TO_RATING: dict[str, Rating] = {
    "failed": Rating.Again,  # 1 - didn't get it
    "hinted": Rating.Hard,  # 2 - solved it with help
    "solved": Rating.Good,  # 3 - solved it
    "easy_solved": Rating.Easy,  # 4 - solved it easily
}

# Our string state names <-> FSRS State enum.
_STATE_BY_NAME: dict[str, State] = {
    "learning": State.Learning,
    "review": State.Review,
    "relearning": State.Relearning,
}


def _as_utc(moment: datetime) -> datetime:
    """FSRS needs timezone-aware UTC datetimes; assume UTC if none was given."""
    return moment if moment.tzinfo else moment.replace(tzinfo=timezone.utc)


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


def _serialize(card: Card, retrievability: float, retrievability_before: float | None) -> dict:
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
    }


def review(
    *,
    result: str,
    reviewed_at: datetime,
    state: dict | None,
    review_duration_ms: int | None,
    desired_retention: float,
    enable_fuzzing: bool,
) -> dict:
    """Apply one review to a pattern and return its new memory state."""
    scheduler = Scheduler(desired_retention=desired_retention, enable_fuzzing=enable_fuzzing)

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
    return _serialize(card, retrievability, retrievability_before)


def retrievability(*, state: dict, at: datetime, desired_retention: float) -> float:
    """Current probability of recalling this pattern at a given moment (for the roadmap)."""
    scheduler = Scheduler(desired_retention=desired_retention)
    card = _build_card(state)
    return scheduler.get_card_retrievability(card, _as_utc(at))
