"""Service configuration, read from environment variables (or a local .env file).

Every setting is prefixed with FSRS_ in the environment, e.g. FSRS_SHARED_SECRET.
`get_settings()` is used as a FastAPI dependency so tests can swap it out easily.
"""

from functools import lru_cache

from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_prefix="FSRS_", env_file=".env", extra="ignore")

    # Shared secret that Laravel must send in the X-FSRS-Secret header. Required and non-empty.
    shared_secret: str = Field(min_length=1)

    # Target probability of recall FSRS aims for when scheduling the next review.
    desired_retention: float = 0.9

    # FSRS adds a little randomness to intervals in production; turn it off in tests
    # so the numbers are reproducible.
    enable_fuzzing: bool = True

    # Informational; the actual port is passed to uvicorn on the command line.
    port: int = 8001


@lru_cache
def get_settings() -> Settings:
    """Build the settings once and reuse them (reads env / .env on first call)."""
    return Settings()
