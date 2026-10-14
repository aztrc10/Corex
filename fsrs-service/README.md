# fsrs-service

Corex's **FSRS microservice**. A tiny, stateless HTTP API that wraps
[`py-fsrs`](https://github.com/open-spaced-repetition/py-fsrs) so the Laravel backend can compute
spaced-repetition schedules without porting the algorithm to PHP.

It knows **nothing** about users, problems, or the database. It receives how a review went plus the
current memory state of **one pattern**, and returns the new state. Laravel owns all persistence and
is the only caller (server-to-server).

## Why three pieces

- **`py-fsrs`** — the algorithm (the math). A library; it can't be called over the network.
- **FastAPI** — the "door": exposes the algorithm as HTTP endpoints and validates input.
- **uvicorn** — the server process that runs FastAPI and listens on the port.

## Run it

```bash
cd fsrs-service
python -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
cp .env.example .env            # then set FSRS_SHARED_SECRET
uvicorn app.main:app --reload --port 8001
```

## Test & lint

```bash
pytest                          # all tests (deterministic: fuzzing is off in tests)
ruff check . && ruff format .   # lint + format
```

## Endpoints

Auth: send the shared secret in the `X-FSRS-Secret` header on every call except `/health`.

### `GET /health`
```json
{ "status": "ok", "service": "fsrs", "fsrs_version": "6.3.2" }
```

### `POST /review`
Request (`state` is `null` the first time a pattern is practiced):
```json
{
  "result": "solved",
  "reviewed_at": "2026-09-06T10:00:00Z",
  "review_duration_ms": 45000,
  "state": {
    "state": "review",
    "step": null,
    "stability": 4.9,
    "difficulty": 6.8,
    "due": "2026-09-06T10:00:00Z",
    "last_review": "2026-09-01T10:00:00Z"
  },
  "due_cap": "2026-09-15T06:00:00Z"
}
```
Response:
```json
{
  "state": "review",
  "step": null,
  "stability": 12.4,
  "difficulty": 6.7,
  "next_review_due": "2026-09-18T10:00:00Z",
  "last_review": "2026-09-06T10:00:00Z",
  "retrievability": 1.0,
  "retrievability_before": 0.87,
  "natural_due": null
}
```

`due_cap` is optional: the latest moment the next review may land (Laravel sends it before a user's
interview). When FSRS schedules past it, `next_review_due` becomes `due_cap` and `natural_due` carries
the date FSRS gave, so the caller can restore it later; otherwise `natural_due` is `null`. A cap at or
before `reviewed_at` is ignored. Stability and difficulty never change because of the cap.

`result` maps to an FSRS rating **inside this service**:
`failed→Again(1)`, `hinted→Hard(2)`, `solved→Good(3)`, `easy_solved→Easy(4)`.

## Scheduling policy

Corex is meant to be used often, not necessarily every day, and one attempt is a whole problem rather
than a flashcard. So the scheduler (constants in `app/engine.py`) runs **without learning or relearning
steps**: no review is ever due minutes later, and FSRS sets every interval from stability, one day at
least. The one exception is `failed`: the pattern comes back the same day, **4 hours** later
(`FAILED_RETRY`), whether it was new or already mastered; only the date moves, never the stability.
Intervals are capped at **60 days** (`MAXIMUM_INTERVAL_DAYS`), so a mastered pattern stays in rotation;
stability keeps growing past it. With fuzzing off, reviewing on each due date gives:

| Every review | Days until the next one |
|---|---|
| `solved` | 2 → 11 → 46 → 60 → 60 |
| `easy_solved` | 8 → 60 → 60 |
| `hinted` | 1 → 3 → 7 → 12 → 18 |
| `failed` | always 4 hours |

A state saved in `learning` or `relearning` by an older version graduates to `review` on its next
review.

## Integration (Phase 5, not here)

Laravel maps a `Report` → this contract, calls `/review`, and upserts the result into
`pattern_states`. FastAPI's auto-generated docs are available at `/docs` while the service runs.
