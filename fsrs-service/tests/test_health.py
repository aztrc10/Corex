"""HTTP test for GET /health."""


def test_health_returns_ok(client):
    response = client.get("/health")

    assert response.status_code == 200
    body = response.json()
    assert body["status"] == "ok"
    assert body["service"] == "fsrs"
    assert body["fsrs_version"]  # a non-empty version string
