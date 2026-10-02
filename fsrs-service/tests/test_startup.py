"""The service must refuse to start without its shared secret."""

import pytest
from fastapi.testclient import TestClient
from pydantic import ValidationError

from app.config import get_settings
from app.main import app


@pytest.mark.parametrize("secret", [None, ""])
def test_startup_fails_without_a_shared_secret(secret, monkeypatch, tmp_path):
    monkeypatch.chdir(tmp_path)  # no .env file to fall back on
    if secret is None:
        monkeypatch.delenv("FSRS_SHARED_SECRET", raising=False)
    else:
        monkeypatch.setenv("FSRS_SHARED_SECRET", secret)
    get_settings.cache_clear()

    with pytest.raises(ValidationError):
        with TestClient(app):
            pass
