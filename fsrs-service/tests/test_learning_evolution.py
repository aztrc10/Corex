"""Simulations of how a pattern's memory evolves across many reviews.

Each test drives the real FSRS engine (fuzzing off = deterministic) through a sequence of reviews,
feeding every result back as the next input, and asserts the qualitative laws of spaced repetition:
stability grows, intervals lengthen, a lapse hurts, and spacing beats cramming. Run with
`pytest -s tests/test_learning_evolution.py` to print the evolution tables.
"""

from datetime import datetime, timedelta, timezone

from app.engine import review

START = datetime(2026, 1, 1, 12, 0, 0, tzinfo=timezone.utc)
RETENTION = 0.9


def _review(result: str, reviewed_at: datetime, state: dict | None) -> dict:
    return review(
        result=result,
        reviewed_at=reviewed_at,
        state=state,
        review_duration_ms=None,
        desired_retention=RETENTION,
        enable_fuzzing=False,
    )


def _next_state(out: dict) -> dict:
    """Turn a review() output into the 'state' input for the next review."""
    return {
        "state": out["state"],
        "step": out["step"],
        "stability": out["stability"],
        "difficulty": out["difficulty"],
        "due": out["next_review_due"],
        "last_review": out["last_review"],
    }


def _fmt(delta: timedelta) -> str:
    secs = delta.total_seconds()
    if secs < 3600:
        return f"{secs / 60:.0f}m"
    if secs < 86400:
        return f"{secs / 3600:.1f}h"
    return f"{secs / 86400:.1f}d"


# Scheduling policies: given the previous output, decide when the next review happens.
def on_time(out: dict) -> datetime:
    return out["next_review_due"]


def cram_daily(out: dict) -> datetime:
    return out["last_review"] + timedelta(days=1)


class Trajectory:
    """Runs a sequence of reviews under a policy and records every step's metrics."""

    def __init__(self, policy):
        self._policy = policy
        self._state: dict | None = None
        self._out: dict | None = None
        self.steps: list[dict] = []

    def do(self, result: str) -> dict:
        reviewed_at = START if self._out is None else self._policy(self._out)
        prev_review = self._out["last_review"] if self._out else reviewed_at
        out = _review(result, reviewed_at, self._state)

        self.steps.append(
            {
                "n": len(self.steps) + 1,
                "gap": reviewed_at - prev_review,
                "result": result,
                "state": out["state"],
                "stability": out["stability"],
                "difficulty": out["difficulty"],
                "interval": out["next_review_due"] - reviewed_at,
                "r_before": out["retrievability_before"],
            }
        )
        self._state = _next_state(out)
        self._out = out
        return out


def _print(title: str, steps: list[dict]) -> None:
    print(f"\n{title}")
    print(
        f"{'#':>2}  {'gap':>6}  {'result':<11}  {'state':<10}  "
        f"{'stab':>8}  {'diff':>5}  {'next in':>8}  {'R@arrival':>9}"
    )
    for s in steps:
        r = "—" if s["r_before"] is None else f"{s['r_before']:.2f}"
        print(
            f"{s['n']:>2}  {_fmt(s['gap']):>6}  {s['result']:<11}  {s['state']:<10}  "
            f"{s['stability']:>8.2f}  {s['difficulty']:>5.2f}  {_fmt(s['interval']):>8}  {r:>9}"
        )


def test_on_time_reviews_grow_stability_and_intervals():
    t = Trajectory(on_time)
    for _ in range(8):
        t.do("solved")
    _print("Scenario 1 - diligent, always on time (all 'solved')", t.steps)

    stability = [s["stability"] for s in t.steps]
    intervals = [s["interval"].total_seconds() for s in t.steps]
    spaced_stability = [s["stability"] for s in t.steps if s["gap"] >= timedelta(days=1)]

    # A success never weakens the memory, and the next review always moves further out.
    assert stability == sorted(stability)
    assert intervals == sorted(intervals) and len(set(intervals)) == len(intervals)
    assert t.steps[-1]["state"] == "review"
    # Reviewing minutes later (a learning step) adds no lasting stability; spaced reviews do.
    assert spaced_stability == sorted(spaced_stability)
    assert len(set(spaced_stability)) == len(spaced_stability)

    # Once in review phase (day-scale intervals), landing on the due date hits the ~90% target.
    for s in t.steps:
        if s["gap"] >= timedelta(days=1):
            assert 0.88 <= s["r_before"] <= 0.93


def test_easy_outpaces_good():
    good = Trajectory(on_time)
    easy = Trajectory(on_time)
    for _ in range(6):
        good.do("solved")
        easy.do("easy_solved")
    _print("Scenario 2a - 'solved' every time", good.steps)
    _print("Scenario 2b - 'easy_solved' every time", easy.steps)

    # Rating a pattern "easy" builds stronger memory (and longer intervals) than plain "solved".
    assert easy.steps[-1]["stability"] > good.steps[-1]["stability"]
    assert easy.steps[-1]["interval"] > good.steps[-1]["interval"]


def test_a_lapse_drops_stability_and_collapses_the_interval():
    t = Trajectory(on_time)
    for result in ["solved", "solved", "solved", "failed", "solved", "solved"]:
        t.do(result)
    _print("Scenario 3 - a lapse in the middle ('failed' at #4)", t.steps)

    before, lapse, after = t.steps[2], t.steps[3], t.steps[4]

    # Forgetting weakens the memory, drops it into relearning, and collapses the next interval...
    assert lapse["stability"] < before["stability"]
    assert lapse["state"] == "relearning"
    assert lapse["interval"] < before["interval"]
    # ...but a successful review afterwards starts rebuilding it.
    assert after["stability"] > lapse["stability"]


def test_spacing_beats_cramming():
    spaced = Trajectory(on_time)
    crammer = Trajectory(cram_daily)
    for _ in range(8):
        spaced.do("solved")
        crammer.do("solved")
    _print("Scenario 4a - spaced (reviews on the due date)", spaced.steps)
    _print("Scenario 4b - crammer (reviews every day)", crammer.steps)

    # Same number of reviews, same rating: spacing builds far more stability than daily cramming.
    # This is the evidence behind the report cooldown (freeze patterns scheduled far out).
    assert spaced.steps[-1]["stability"] > crammer.steps[-1]["stability"]
    assert spaced.steps[-1]["interval"] > crammer.steps[-1]["interval"]
