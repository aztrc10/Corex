"""Request/response shapes.

Pydantic validates these automatically: if a client sends a wrong `result`, a
missing field, or a badly-formatted date, FastAPI answers 422 on its own — we
never write that validation by hand.
"""

from datetime import datetime
from typing import Literal

from pydantic import BaseModel, model_validator

# The four outcomes a user can report in Corex.
Result = Literal["failed", "hinted", "solved", "easy_solved"]

# FSRS memory phases for a pattern.
StateName = Literal["learning", "review", "relearning"]


class CardState(BaseModel):
    """The current FSRS memory state of ONE pattern (maps 1:1 to `pattern_states`)."""

    state: StateName
    step: int | None = None
    stability: float
    difficulty: float
    due: datetime
    last_review: datetime | None = None

    @model_validator(mode="after")
    def _step_matches_state(self) -> "CardState":
        # FSRS keeps a step index only during learning/relearning; review cards have none.
        if self.state == "review" and self.step is not None:
            raise ValueError("A review-state card must not carry a step.")
        if self.state in ("learning", "relearning") and self.step is None:
            raise ValueError("A learning/relearning card requires an integer step.")
        return self


class ReviewRequest(BaseModel):
    """What Laravel sends when a user reports an attempt on a pattern."""

    result: Result
    reviewed_at: datetime
    review_duration_ms: int | None = None  # optional; only used for future weight tuning
    state: CardState | None = None  # None means this pattern is being practiced for the first time
    # The latest moment the next review may land; None leaves the date FSRS gives.
    due_cap: datetime | None = None


class ReviewResponse(BaseModel):
    """The new memory state after applying the review. Laravel persists this."""

    state: StateName
    step: int | None
    stability: float
    difficulty: float
    next_review_due: datetime
    last_review: datetime | None
    retrievability: float
    retrievability_before: float | None  # recall probability on arrival; null on a first review
    natural_due: datetime | None  # FSRS's own date when `due_cap` moved it earlier; null otherwise
