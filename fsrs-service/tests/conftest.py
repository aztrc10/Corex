"""Shared test setup.

We override `get_settings` so tests use a fixed secret and turn FSRS fuzzing OFF,
which makes the scheduled intervals reproducible. Startup reads the real settings
(see `app.main.lifespan`), so the environment gets the same secret too: tests never
depend on a local .env file.
"""

import pytest
from fastapi.testclient import TestClient

from app.config import Settings, get_settings
from app.main import app

TEST_SECRET = "test-secret"
AUTH_HEADER = {"X-FSRS-Secret": TEST_SECRET}


def _test_settings() -> Settings:
    return Settings(shared_secret=TEST_SECRET, desired_retention=0.9, enable_fuzzing=False)


@pytest.fixture(autouse=True)
def settings_env(monkeypatch):
    monkeypatch.setenv("FSRS_SHARED_SECRET", TEST_SECRET)
    get_settings.cache_clear()
    yield
    get_settings.cache_clear()


@pytest.fixture
def client():
    app.dependency_overrides[get_settings] = _test_settings
    with TestClient(app) as test_client:
        yield test_client
    app.dependency_overrides.clear()
