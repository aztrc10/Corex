"""Internal auth: a single shared secret that only Laravel knows.

This is server-to-server, so there is no user login here. Laravel sends the
secret in the `X-FSRS-Secret` header; if it is missing or wrong, we answer 401.
"""

import secrets

from fastapi import Depends, Header, HTTPException, status

from .config import Settings, get_settings


def verify_secret(
    x_fsrs_secret: str | None = Header(default=None),
    settings: Settings = Depends(get_settings),
) -> None:
    # `compare_digest` compares in constant time, so an attacker can't guess the
    # secret character by character by measuring how long the check takes.
    if x_fsrs_secret is None or not secrets.compare_digest(x_fsrs_secret, settings.shared_secret):
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="unauthorized")
