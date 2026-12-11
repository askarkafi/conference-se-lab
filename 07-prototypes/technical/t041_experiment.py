"""Disposable comparison of three local topologies with identical artificial fixtures."""

import argparse
from concurrent.futures import ThreadPoolExecutor
import json
from multiprocessing import get_context
import platform
from statistics import median
from threading import Barrier, Lock
from time import perf_counter_ns


CHANNELS = ("ui", "api", "file", "export", "notification")
IDENTITIES = {"author": "SYNTH-AUTHOR-IDENTITY", "reviewer": "SYNTH-REVIEWER-IDENTITY"}
MIN_REVIEWS = 2  # Experimental fixture only.


class ReviewStore:
    """Data and membership for two equally shaped synthetic conferences."""

    def __init__(self):
        self.members = {
            "A": {"author": "author", "reviewer": "reviewer", "chair": "chair"},
            "B": {"other-author": "author", "other-reviewer": "reviewer", "other-chair": "chair"},
        }
        self.valid = {"A": 2, "B": 2}
        self.revision = {"A": 0, "B": 0}
        self.audit = []


def handle_review(store, action, actor, conference, channel="", dirty=False):
    role = store.members.get(conference, {}).get(actor)
    if not role or (action in {"revoke", "invalidate", "count", "inspect"} and role != "chair"):
        store.audit.append({"conference": conference, "action": action, "outcome": "denied"})
        return {"outcome": "denied"}
    if action == "invalidate":
        store.valid[conference] = max(0, store.valid[conference] - 1)
        store.revision[conference] += 1
    elif action == "revoke":
        store.members[conference] = {
            member: assigned_role for member, assigned_role in store.members[conference].items()
            if assigned_role != "reviewer"
        }
    elif action == "inspect":
        entries = [item for item in store.audit if item["conference"] == conference]
        return {
            "roles": sorted(store.members[conference].values()),
            "denials": len(entries),
            "last_denial": entries[-1] if entries else None,
        }
    elif action == "read":
        if channel not in CHANNELS:
            raise ValueError(f"Unknown channel: {channel}")
        if channel == "file" and dirty:
            # The fixed invalid fixture has a known marker. Real file review belongs to Q-008.
            raw_file = f"synthetic-draft {IDENTITIES['author']}"
            if any(marker in raw_file for marker in IDENTITIES.values()):
                return {"outcome": "quarantined"}
        visible = "review-summary" if role == "author" else "anonymous-submission"
        return {
            "outcome": "allowed",
            "channel": channel,
            "payload": {"reference": f"{conference}-17", "content": visible},
        }
    elif action != "count":
        raise ValueError(f"Unknown operation: {action}")
    return {"outcome": "allowed", "valid": store.valid[conference], "revision": store.revision[conference]}


class ReviewModule:
    """Public module port. The application cannot access the module's store through it."""

    def __init__(self):
        self._data = ReviewStore()

    def request(self, *args):
        return handle_review(self._data, *args)


def serve(requests):
    review = ReviewModule()
    try:
        requests.send("ready")
        while True:
            args = requests.recv()
            if args is None:
                return
            requests.send(review.request(*args))
    finally:
        requests.close()


class ReviewProcess:
    """Run the same module behind a real local process boundary."""

    def __init__(self):
        context = get_context("spawn")
        self._port, peer = context.Pipe()
        self._process = context.Process(target=serve, args=(peer,), name="synthetic-review-store")
        try:
            self._process.start()
        except Exception:
            self._port.close()
            raise
        finally:
            peer.close()
        try:
            if not self._port.poll(5) or self._port.recv() != "ready":
                raise TimeoutError("The review process did not become ready")
        except Exception:
            self.close()
            raise

    def request(self, *args):
        self._port.send(args)
        if not self._port.poll(5):
            raise TimeoutError("The review process did not return a response")
        return self._port.recv()

    def close(self):
        try:
            if self._process.is_alive():
                self._port.send(None)
        finally:
            self._port.close()
            self._process.join(5)
            if self._process.is_alive():
                self._process.terminate()
                self._process.join()


class Application:
    """Shared publication semantics and serialized use-case coordination."""

    def __init__(self, review_request):
        self._review = review_request
        self._lock = Lock()
        self._publications = {}
        self._attempts = {}

    def call(self, operation, actor, conference, channel="", dirty=False):
        with self._lock:
            if operation == "publish":
                if actor != "chair" or conference != "A":
                    return {"outcome": "denied"}
                if conference in self._publications:
                    return {"outcome": "already-published"}
                gate = self._review("count", actor, conference)
                if gate["outcome"] != "allowed" or gate["valid"] < MIN_REVIEWS:
                    return {"outcome": "retained-internal", "revision": gate.get("revision")}
                self._publications[conference] = gate["revision"]
                self._attempts[conference] = []
                return {"outcome": "published", "revision": gate["revision"]}
            if operation == "deliver":
                if actor != "chair" or conference not in self._publications:
                    return {"outcome": "denied"}
                attempts = self._attempts[conference]
                if "delivered" not in attempts:
                    attempts.append("failed" if dirty else "delivered")
                return {"outcome": attempts[-1]}
            if operation == "result":
                if actor != "author" or conference != "A":
                    return {"outcome": "denied"}
                published = conference in self._publications
                return {"outcome": "visible" if published else "hidden",
                        "logical_notices": int(published), "attempts": len(self._attempts.get(conference, ()))}
            return self._review(operation, actor, conference, channel, dirty)


def setup(option):
    if option == "layered":
        data = ReviewStore()

        def direct(*args):
            return handle_review(data, *args)

        return Application(direct), None
    if option == "modular":
        return Application(ReviewModule().request), None
    process = ReviewProcess()
    return Application(process.request), process


def run_case(option, case, iterations):
    milliseconds = []
    startup = []
    orders = {}
    output = {"case": case.__name__, "status": "pass", "planned_runs": iterations}
    for iteration in range(1, iterations + 1):
        process = None
        start = perf_counter_ns()
        try:
            app, process = setup(option)
            ready = perf_counter_ns()
            startup.append((ready - start) / 1e6)
            order = case(app.call)
            milliseconds.append((perf_counter_ns() - ready) / 1e6)
            if order is not None:
                orders[order] = orders.get(order, 0) + 1
        except Exception as error:
            output.update(status="fail", iteration=iteration, cause=f"{type(error).__name__}: {error}")
            break
        finally:
            if process:
                process.close()
    output["successful_runs"] = len(milliseconds)
    if milliseconds:
        output["median_case_ms"] = round(median(milliseconds), 3)
        output["median_setup_ms"] = round(median(startup), 3)
    if orders:
        output["observed_orders"] = orders
    return output


def isolation(call):
    before = call("inspect", "other-chair", "B")
    for channel in CHANNELS:
        assert call("read", "reviewer", "A", channel)["payload"]["reference"] == "A-17", channel
        assert call("read", "reviewer", "B", channel) == {"outcome": "denied"}, channel
        assert call("read", "other-reviewer", "B", channel)["payload"]["reference"] == "B-17", channel
    assert call("revoke", "chair", "B") == {"outcome": "denied"}
    after = call("inspect", "other-chair", "B")
    assert before["roles"] == after["roles"]
    assert after["denials"] - before["denials"] == len(CHANNELS) + 1
    assert after["last_denial"] == {"conference": "B", "action": "revoke", "outcome": "denied"}
    call("revoke", "chair", "A")
    assert all(call("read", "reviewer", "A", channel) == {"outcome": "denied"} for channel in CHANNELS)


def confidentiality(call):
    def disclosed(value):
        return any(marker in json.dumps(value) for marker in IDENTITIES.values())

    assert disclosed({"fault-control": IDENTITIES["author"]})  # Verify the detector rejects a seeded bad response.
    for role, expected in (("reviewer", "anonymous-submission"), ("author", "review-summary")):
        for channel in CHANNELS:
            response = call("read", role, "A", channel)
            assert response["outcome"] == "allowed" and response["payload"]["content"] == expected
            assert not disclosed(response), (role, channel)
    assert call("read", "reviewer", "A", "file", True) == {"outcome": "quarantined"}


def invalidate_first(call):
    assert call("result", "author", "A")["outcome"] == "hidden"
    assert call("invalidate", "chair", "A")["revision"] == 1
    assert call("publish", "chair", "A") == {"outcome": "retained-internal", "revision": 1}
    assert call("result", "author", "A") == {"outcome": "hidden", "logical_notices": 0, "attempts": 0}


def publish_first_and_retry(call):
    assert call("publish", "reviewer", "A") == {"outcome": "denied"}
    assert call("publish", "chair", "A") == {"outcome": "published", "revision": 0}
    assert call("invalidate", "chair", "A")["revision"] == 1
    assert call("publish", "chair", "A") == {"outcome": "already-published"}
    assert call("deliver", "chair", "A", "", True) == {"outcome": "failed"}
    assert call("result", "author", "A")["outcome"] == "visible"
    assert call("deliver", "chair", "A") == {"outcome": "delivered"}
    assert call("deliver", "chair", "A") == {"outcome": "delivered"}
    assert call("result", "author", "A") == {"outcome": "visible", "logical_notices": 1, "attempts": 2}


def concurrent_requests(call):
    gate = Barrier(2, timeout=5)

    def concurrent(action):
        gate.wait()
        return call(action, "chair", "A")

    with ThreadPoolExecutor(max_workers=2) as pool:
        publish = pool.submit(concurrent, "publish")
        invalidate = pool.submit(concurrent, "invalidate")
        order = publish.result(timeout=10)
        assert invalidate.result(timeout=10)["revision"] == 1
    expected = {"published": (0, "visible", 1), "retained-internal": (1, "hidden", 0)}
    revision, visible, notices = expected[order["outcome"]]
    assert order["revision"] == revision
    final = call("result", "author", "A")
    assert (final["outcome"], final["logical_notices"]) == (visible, notices)
    return order["outcome"]


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--iterations", type=int, default=3)
    parser.add_argument("--option", choices=("all", "layered", "modular", "process"), default="all")
    args = parser.parse_args()
    if args.iterations < 1:
        parser.error("--iterations must be positive")
    candidates = ("layered", "modular", "process") if args.option == "all" else (args.option,)
    cases = (isolation, confidentiality, invalidate_first, publish_first_and_retry, concurrent_requests)
    observations = {option: [run_case(option, case, args.iterations) for case in cases]
                    for option in candidates}
    print(json.dumps({"runtime": platform.python_version(), "system": platform.system(),
                      "observations": observations}, indent=2))
    return int(any(row["status"] != "pass" for rows in observations.values() for row in rows))


if __name__ == "__main__":
    raise SystemExit(main())
