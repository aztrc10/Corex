"""FastAPI application: the "door" that exposes the FSRS engine over HTTP.

Routes:
    GET  /health   - liveness check (no secret required)
    POST /review   - apply a review, return the pattern's new memory state
"""

from collections.abc import AsyncIterator
from contextlib import asynccontextmanager
from importlib.metadata import PackageNotFoundError, version

from fastapi import Depends, FastAPI, Request
from fastapi.responses import JSONResponse

from . import engine
from .config import Settings, get_settings
from .schemas import ReviewRequest, ReviewResponse
from .security import verify_secret

try:
    FSRS_VERSION = version("fsrs")
except PackageNotFoundError:  # pragma: no cover - only if the package is missing
    FSRS_VERSION = "unknown"


@asynccontextmanager
async def lifespan(_app: FastAPI) -> AsyncIterator[None]:
    # Read the settings at boot, not on the first review: a missing secret must stop the service
    # from starting instead of letting /health say "ok" while every /review fails.
    get_settings()
    yield


app = FastAPI(title="Corex FSRS Service", version="1.0.0", lifespan=lifespan)


@app.exception_handler(ValueError)
def handle_value_error(request: Request, exc: ValueError) -> JSONResponse:
    # Input the algorithm rejected (a bad memory state) is a client error, not a server crash.
    return JSONResponse(status_code=422, content={"detail": str(exc)})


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
        due_cap=payload.due_cap,
    )
    return ReviewResponse(**result)
