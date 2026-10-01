# Corex

**Pattern-retention trainer for LeetCode-style practice.**

Corex helps students who prepare with LeetCode-style problems actually *retain* the solving patterns
over time — not just check them off once.

---

## Purpose

Existing resources (NeetCode, pattern guides) teach solving **patterns** but only measure whether you
solved a checklist once. They don't measure whether you still remember the pattern weeks later.

Corex closes that gap. It tracks **per-pattern retention** and tells you **what to review and when**.

**Corex does not include a code editor or run your solutions.** You solve problems wherever you want
(LeetCode, etc.) and **report the outcome** in Corex. The app's job is to model your memory of each
pattern and schedule reviews.

**Non-goals (now):** integrated code editor, solution execution, auto-generated problem catalog,
"instance memorization vs. pattern generalization" detection. These are future extensions.

---

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend API | **Laravel** — pure REST API (no Blade in the user flow) |
| Frontend | **Vue 3** SPA — Vite, TypeScript, feature-first architecture |
| Retention engine | **Python** microservice using **`py-fsrs`** (FSRS), called by Laravel over HTTP — *planned, not built yet* |
| Database | **PostgreSQL** (Docker) |
| Auth | **Laravel Sanctum** — bearer tokens |
| Charts | **Chart.js** (MVP) |

The stack is polyglot by deliberate design: FSRS is used directly from Python via `py-fsrs` rather
than ported to PHP.

---

## Architecture & repo layout

The backend and frontend are two independent apps — no root `package.json` or `composer.json`. Either
can be deployed or rebuilt without touching the other.

```text
Corex/
├── backend/        # Laravel REST API (Sanctum, Postgres)
├── frontend/       # Vue 3 + Vite SPA
└── fsrs-service/   # Python FSRS microservice — PLANNED, not created yet
```

**Request path in development:**

```text
Browser ──▶ Vite dev server :5173 ──(proxy /api)──▶ Laravel :8000 ──(on Report)──▶ Python FSRS service
```

The Vite proxy makes every API call same-origin, so **no CORS is needed in dev**. Auth is via bearer
tokens (no cookies, no CSRF round trip).

---

## Roles

Two roles live in one `users` table via a `role` column:

- **`admin`** — curates the catalog. Creates and edits `Pattern`s (tier, parent category,
  prerequisites) and, within each pattern, the recommended `Problem`s. The catalog is curated, never
  generated or edited by end users.
- **`user`** — consumes the curated catalog, reports attempts on the listed problems, and sees their
  roadmap and retention dashboard. Cannot create or edit patterns or problems.

The relationship is hierarchical and the UI must reflect it: a **pattern**, and inside it the list of
**recommended problems for that pattern** — never a flat list of problems with a loose tag.

---

## The retention engine (FSRS)

Corex uses **FSRS** (Free Spaced Repetition Scheduler), the algorithm used by modern Anki — not SM-2
and not a custom heuristic.

- **The FSRS item is the PATTERN, not the individual problem.** Each pattern has its own per-user
  memory state. A `Report` on a `Problem` updates the `PatternState` of the pattern that problem
  belongs to.
- **No fixed-day schedule** (no "Day 1, 2, 4, 8, 16, 32"). FSRS's default parameters already handle
  the first review of any item — no external bootstrap. The app works only with `next_review_due` as
  a date computed by FSRS, never as "day N of a sequence". The roadmap and dashboard show **dates and
  retention state**, never day counts.

---

## The core loop

1. **Report** — the user reports an attempt on a specific problem with a result
   (`failed | hinted | solved | easy_solved`). The problem may be outside the catalog: a LeetCode,
   Codeforces, AtCoder or CSES link, or just a name. Once enough users report the same outside
   problem, it becomes a candidate the admin can add to the catalog.
2. **Retention update** — the result maps to an FSRS rating; the memory state of the problem's pattern
   is recomputed for that user (stability, difficulty, retrievability, `next_review_due`).
3. **Roadmap** — a review queue prioritized by which pattern is closest to being forgotten
   (`next_review_due` overdue, lowest `retrievability` first), plus a suggestion for the next new
   pattern to introduce based on prerequisites.
4. **Notifications** — a scheduled job warns the user when a pattern is due for review.

---

## Development phases

### Phase 0 — Scaffold

Laravel + Sanctum (`HasApiTokens` on `User`); `GET /api/ping` under `throttle:api-public`; named rate
limiters (`api-public`, `api-private`, `auth-login`); JSON error rendering for `api/*`; PostgreSQL
`corex` in Docker (`sql/`, base tables migrated); Vue `shared/services` (`apiClient.ts`, `storage.ts`
with key `corex.auth.token`, `session.ts` `restoreSession()`); `frontend/types/api.ts` response
envelope; Vite proxy `/api` + `/storage` → `:8000`.

Auth transport and the front↔back wiring already exist.

### Phase 1 — REST API design 

**Endpoint planning only — no implementation.** The deliverable of this phase is the designed
endpoint contract, decided and written down before any controller exists. What gets planned:

- The full list of resource endpoints and their methods (auth, patterns, problems, reports, roadmap,
  dashboard, and the admin catalog CRUD).
- Which endpoints require `auth:sanctum` and which additionally sit behind a `role:admin` middleware.
- The standard response envelope, reusing `frontend/types/api.ts`
  (`ApiResourceResponse<T>` / `ApiPaginatedResponse<T>`), backed by Eloquent API Resources.
- The JSON error format (`{ message, errors? }`, already forced for `api/*`) and API versioning
  under `/api`.
- The throttle applied to each group (`auth-login` on login, `api-private` on authenticated traffic).
- The internal Laravel → Python (FSRS) boundary that the Report flow will call.

### Phase 2 — Data model

Migrations (`role` on `users`, `patterns`, `pattern_prerequisite`, `problems`, `reports`,
`pattern_states`), Eloquent models + relationships + enums + factories, the `role:admin` middleware,
and seeders:

- **Tier 1 (7):** HashMap/HashSet, Two Pointers, Sliding Window, BFS/DFS, Binary Search, Dynamic
  Programming, Backtracking — with example problems.
- **Tier 2 (6):** Stack/Monotonic Stack, Merge Intervals, Top K (Heap), Prefix Sum, Greedy, Fast &
  Slow Pointers.
- **Tier 3 (names only):** Topological Sort, Union-Find, Trie, Bit Manipulation, Two Heaps, K-way
  Merge.

Prerequisites are admin-filled, never auto-generated. The full NeetCode-150 list is **not**
transcribed — the admin completes problems manually from neetcode.io/practice or another source.

### Phase 3 — Admin catalog CRUD

Pattern CRUD and nested Problem CRUD (admin only), backing the endpoints from Phase 1.

### Phase 4 — Python FSRS microservice

`py-fsrs` behind a small FastAPI service, isolated and unit-tested independently of Laravel.

### Phase 5 — Report → FSRS → PatternState

Report endpoint maps `result` → rating, calls the FSRS service, and upserts `PatternState` per
`(user_id, pattern_id)`.

### Phase 6 — Roadmap logic

Prioritization by overdue `next_review_due` and lowest `retrievability`; next new pattern chosen by
prerequisites.

### Phase 7 — User frontend

Pattern detail (tier, prerequisites, nested problems) with the per-problem report form, and the
roadmap — following the `vue-feature-first-architecture` skill, with role-separated routes.

### Phase 8 — Dashboard

Retrievability curve (Chart.js) + today's review queue.

### Phase 9 — Admin frontend

CRUD UI for patterns and nested problems.

### Phase 10 — Notifications job

Scheduled job warning that a pattern is due — last, not critical to validate the core loop.

---

## Getting started

**1. Database (Docker):**

```bash
cd sql && docker compose up -d
```

**2. Backend (Laravel API, port 8000):**

```bash
cd backend && php artisan serve
```

**3. Frontend (Vue SPA, port 5173):**

```bash
cd frontend && npm run dev
```

Start the backend **before** the frontend: the SPA restores the session before mounting, so a down
backend renders a blank page (check the network tab, not the components).

### Queue worker (auth emails)

Password-reset links, verification resends and password-changed notices are queued on the
`database` connection (`QUEUE_CONNECTION=database`) as encrypted jobs, and only a worker sends them.
Without a worker the API still answers normally, but no email leaves.

```bash
cd backend && php artisan queue:work
```

- **Retries:** each job tries 3 times, waiting 60 s and then 300 s. An SMTP failure never turns a
  password change into an HTTP error; it is retried by the worker.
- **Deploys:** workers keep the old code in memory. Run `php artisan queue:restart` after every deploy
  and let the process supervisor (systemd, Supervisor, Forge…) start them again.
- **Failed jobs:** exhausted jobs land in `failed_jobs`. Watch them with `php artisan queue:failed`,
  retry with `php artisan queue:retry <id|all>`, and discard with `php artisan queue:forget <id>`.
  Payloads are encrypted with `APP_KEY`, so rotating the key strands the pending ones.
- If the queue cannot store a request, `forgot-password` and `verification-notification` answer a
  neutral `503 service-unavailable` for every address.

### Problems outside the catalog

A report can name a problem that is not in the catalog. A link from LeetCode, Codeforces, AtCoder or
CSES is reduced to the judge's own id (`codeforces:1850A`); Corex stores only that and rebuilds the
link itself, so a pasted URL is never shown back. When `COREX_CANDIDATE_MIN_REPORTERS` distinct users
(verified and active; 3 by default) report the same one, it shows up in *Admin › Candidatos* with
how many practised it under each pattern. Approving it creates the catalog problem and moves those
reports to it; rejecting it keeps them as history.

**PostgreSQL tests.** Lock and concurrency tests live in `backend/tests/Postgres` and are skipped
unless `DB_TEST_PGSQL_DATABASE` names a disposable database (they rebuild its schema on every test):

```bash
cd backend && DB_TEST_PGSQL_DATABASE=corex_testing php artisan test --compact tests/Postgres
```

**Health checks** (each failing one points at the broken layer):

```bash
curl -i http://127.0.0.1:8000/up          # 1. framework alive
curl -s http://127.0.0.1:8000/api/ping     # 2. API + database
curl -s http://127.0.0.1:5173/api/ping     # 3. the Vite proxy
```

### Documentación automática de API

La documentación OpenAPI la genera **Scramble** a partir de los atributos del controlador. Por defecto
solo es accesible en entorno local (`APP_ENV=local`):

- `http://127.0.0.1:8000/docs/api`
- `http://127.0.0.1:8000/docs/api.json`
