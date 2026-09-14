"""Pure unit tests for the FSRS engine (no HTTP, no FastAPI)."""

from datetime import datetime, timedelta, timezone

import pytest
from fsrs import Rating

from app.engine import RESULT_TO_RATING, review

NOW = datetime(2026, 9, 6, 10, 0, 0, tzinfo=timezone.utc)


def _existing_state() -> dict:
    return {
        "state": "review",
        "step": None,
        "stability": 4.9,
        "difficulty": 6.8,
        "due": datetime(2026, 9, 6, 10, 0, 0, tzinfo=timezone.utc),
        "last_review": datetime(2026, 9, 1, 10, 0, 0, tzinfo=timezone.utc),
    }


def _review(result: str, state: dict | None) -> dict:
    return review(
        result=result,
        reviewed_at=NOW,
        state=state,
        review_duration_ms=None,
        desired_retention=0.9,
        enable_fuzzing=False,
    )


def test_result_maps_to_expected_rating():
    assert RESULT_TO_RATING["failed"] == Rating.Again
    assert RESULT_TO_RATING["hinted"] == Rating.Hard
    assert RESULT_TO_RATING["solved"] == Rating.Good
    assert RESULT_TO_RATING["easy_solved"] == Rating.Easy


def test_first_review_produces_a_valid_card():
    out = _review("solved", None)

    assert out["stability"] > 0
    assert out["difficulty"] > 0
    assert out["next_review_due"] > NOW  # the next review is scheduled in the future
    assert out["retrievability_before"] is None  # no prior memory on a first review


def test_solved_increases_stability():
    out = _review("solved", _existing_state())

    assert out["stability"] > 4.9  # remembering it makes the memory more stable


def test_failed_lowers_stability():
    out = _review("failed", _existing_state())

    assert out["stability"] < 4.9  # forgetting it weakens the memory


@pytest.mark.parametrize("result", ["failed", "hinted", "solved", "easy_solved"])
def test_retrievability_is_a_probability(result):
    out = _review(result, _existing_state())

    assert 0.0 <= out["retrievability"] <= 1.0


def test_retrievability_before_is_reported_with_prior_state():
    out = _review("solved", _existing_state())

    assert out["retrievability_before"] is not None
    assert 0.0 <= out["retrievability_before"] <= 1.0


def test_non_utc_offset_is_treated_as_the_same_instant():
    # 04:00 at -06:00 is the same instant as 10:00Z (NOW): the result must be identical.
    reviewed_at = datetime(2026, 9, 6, 4, 0, 0, tzinfo=timezone(timedelta(hours=-6)))
    from_offset = review(
        result="solved",
        reviewed_at=reviewed_at,
        state=_existing_state(),
        review_duration_ms=None,
        desired_retention=0.9,
        enable_fuzzing=False,
    )
    from_utc = _review("solved", _existing_state())

    assert from_offset["stability"] == from_utc["stability"]
    assert from_offset["next_review_due"] == from_utc["next_review_due"]
