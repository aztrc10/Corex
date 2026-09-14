"""HTTP tests for POST /review (and its security)."""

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
