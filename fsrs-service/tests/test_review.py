"""HTTP tests for POST /review (and its security)."""

from datetime import datetime

import pytest

from app import engine
from tests.conftest import AUTH_HEADER

EXPECTED_KEYS = {
    "state",
    "step",
    "stability",
    "difficulty",
    "next_review_due",
    "last_review",
    "retrievability",
    "retrievability_before",
    "natural_due",
}


def _payload(result: str = "solved", with_state: bool = True) -> dict:
    body = {"result": result, "reviewed_at": "2026-09-06T10:00:00Z"}
    if with_state:
        body["state"] = {
            "state": "review",
            "step": None,
            "stability": 4.9,
            "difficulty": 6.8,
            "due": "2026-09-06T10:00:00Z",
            "last_review": "2026-09-01T10:00:00Z",
        }
    return body


def test_review_first_time_without_state(client):
    response = client.post("/review", json=_payload(with_state=False), headers=AUTH_HEADER)

    assert response.status_code == 200
    body = response.json()
    assert set(body) == EXPECTED_KEYS
    assert body["stability"] > 0
    assert body["retrievability_before"] is None  # first review has no prior memory


@pytest.mark.parametrize("result", ["failed", "hinted", "solved", "easy_solved"])
def test_review_accepts_every_result(client, result):
    response = client.post("/review", json=_payload(result), headers=AUTH_HEADER)

    assert response.status_code == 200
    assert 0.0 <= response.json()["retrievability"] <= 1.0


@pytest.mark.parametrize(
    ("result", "next_review_due"),
    [
        ("failed", "2026-09-06T14:00:00Z"),
        ("hinted", "2026-09-07T10:00:00Z"),
        ("solved", "2026-09-08T10:00:00Z"),
        ("easy_solved", "2026-09-14T10:00:00Z"),
    ],
)
def test_review_schedules_a_first_attempt_by_its_result(client, result, next_review_due):
    response = client.post("/review", json=_payload(result, with_state=False), headers=AUTH_HEADER)

    assert response.status_code == 200
    body = response.json()
    assert body["state"] == "review"
    assert body["step"] is None
    assert datetime.fromisoformat(body["next_review_due"]) == datetime.fromisoformat(
        next_review_due
    )


def test_review_rejects_an_invalid_result(client):
    response = client.post("/review", json=_payload("cheated"), headers=AUTH_HEADER)

    assert response.status_code == 422


def test_review_requires_the_secret_header(client):
    response = client.post("/review", json=_payload())

    assert response.status_code == 401


def test_review_rejects_a_wrong_secret(client):
    response = client.post("/review", json=_payload(), headers={"X-FSRS-Secret": "nope"})

    assert response.status_code == 401


def test_review_accepts_a_non_utc_offset(client):
    body = _payload()
    body["reviewed_at"] = "2026-09-06T04:00:00-06:00"  # same instant as 10:00Z
    response = client.post("/review", json=body, headers=AUTH_HEADER)

    assert response.status_code == 200


def test_review_rejects_a_learning_state_without_a_step(client):
    body = _payload()
    body["state"]["state"] = "learning"
    body["state"]["step"] = None  # invalid: learning needs a step
    response = client.post("/review", json=body, headers=AUTH_HEADER)

    assert response.status_code == 422


def test_algorithm_errors_return_422(client, monkeypatch):
    def _boom(**kwargs):
        raise ValueError("bad memory state")

    monkeypatch.setattr(engine, "review", _boom)
    response = client.post("/review", json=_payload(), headers=AUTH_HEADER)

    assert response.status_code == 422
    assert "bad memory state" in response.json()["detail"]


@pytest.mark.parametrize("first_result", ["failed", "hinted", "solved", "easy_solved"])
def test_review_response_can_be_reused_as_the_next_review_state(client, first_result):
    first = client.post(
        "/review", json=_payload(first_result, with_state=False), headers=AUTH_HEADER
    )
    assert first.status_code == 200
    previous = first.json()
    payload = {
        "result": "solved",
        "reviewed_at": previous["next_review_due"],
        "review_duration_ms": 45000,
        "state": {
            "state": previous["state"],
            "step": previous["step"],
            "stability": previous["stability"],
            "difficulty": previous["difficulty"],
            "due": previous["next_review_due"],
            "last_review": previous["last_review"],
        },
    }

    response = client.post("/review", json=payload, headers=AUTH_HEADER)

    assert response.status_code == 200
    current = response.json()
    assert set(current) == EXPECTED_KEYS
    assert current["stability"] > 0
    assert 0.0 <= current["retrievability_before"] <= 1.0
    assert datetime.fromisoformat(current["last_review"]) == datetime.fromisoformat(
        previous["next_review_due"]
    )
    assert datetime.fromisoformat(current["next_review_due"]) > datetime.fromisoformat(
        current["last_review"]
    )


@pytest.mark.parametrize(
    ("state", "step", "message"),
    [
        ("review", 0, "A review-state card must not carry a step."),
        ("relearning", None, "A learning/relearning card requires an integer step."),
    ],
)
def test_review_rejects_inconsistent_memory_phases(client, state, step, message):
    payload = _payload()
    payload["state"].update(state=state, step=step)

    response = client.post("/review", json=payload, headers=AUTH_HEADER)

    assert response.status_code == 422
    errors = response.json()["detail"]
    assert any(error["loc"] == ["body", "state"] and message in error["msg"] for error in errors)


def test_review_converts_stored_timestamps_and_review_time_to_the_same_utc_instant(client):
    utc = client.post("/review", json=_payload(), headers=AUTH_HEADER)
    payload = _payload()
    payload["reviewed_at"] = "2026-09-06T04:00:00-06:00"
    payload["state"]["due"] = "2026-09-06T04:00:00-06:00"
    payload["state"]["last_review"] = "2026-09-01T04:00:00-06:00"

    offset = client.post("/review", json=payload, headers=AUTH_HEADER)

    assert utc.status_code == offset.status_code == 200
    assert offset.json() == utc.json()


def test_review_caps_the_due_date_and_returns_the_one_fsrs_gave(client):
    uncapped = client.post("/review", json=_payload(), headers=AUTH_HEADER).json()
    capped = client.post(
        "/review", json={**_payload(), "due_cap": "2026-09-07T06:00:00Z"}, headers=AUTH_HEADER
    ).json()

    assert uncapped["natural_due"] is None
    assert datetime.fromisoformat(capped["next_review_due"]) == datetime.fromisoformat(
        "2026-09-07T06:00:00+00:00"
    )
    assert capped["natural_due"] == uncapped["next_review_due"]
    assert capped["stability"] == uncapped["stability"]
