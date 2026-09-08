"""FastAPI application: the "door" that exposes the FSRS engine over HTTP.

Routes:
    GET  /health          - liveness check (no secret required)
    POST /review          - apply a review, return the pattern's new memory state
    POST /retrievability  - current recall probability of a pattern (for the roadmap)
"""

from importlib.metadata import PackageNotFoundError, version

from fastapi import Depends, FastAPI

from . import engine
from .config import Settings, get_settings
from .schemas import (
    RetrievabilityRequest,
    RetrievabilityResponse,
    ReviewRequest,
    ReviewResponse,
)
from .security import verify_secret

try:
    FSRS_VERSION = version("fsrs")
except PackageNotFoundError:  # pragma: no cover - only if the package is missing
    FSRS_VERSION = "unknown"

app = FastAPI(title="Corex FSRS Service", version="1.0.0")


@app.get("/health")
def health() -> dict:
    """Simple liveness probe. No secret needed."""
    return {"status": "ok", "service": "fsrs", "fsrs_version": FSRS_VERSION}


@app.post("/review", response_model=ReviewResponse, dependencies=[Depends(verify_secret)])
def review(payload: ReviewRequest, settings: Settings = Depends(get_settings)) -> ReviewResponse:
    result = engine.review(
        result=payload.result,
        reviewed_at=payload.reviewed_at,
        state=payload.state.model_dump() if payload.state else None,
        review_duration_ms=payload.review_duration_ms,
        desired_retention=settings.desired_retention,
        enable_fuzzing=settings.enable_fuzzing,
    )
    return ReviewResponse(**result)


@app.post(
    "/retrievability",
    response_model=RetrievabilityResponse,
    dependencies=[Depends(verify_secret)],
)
def retrievability(
    payload: RetrievabilityRequest,
    settings: Settings = Depends(get_settings),
) -> RetrievabilityResponse:
    value = engine.retrievability(
        state=payload.state.model_dump(),
        at=payload.at,
        desired_retention=settings.desired_retention,
    )
    return RetrievabilityResponse(retrievability=value)
