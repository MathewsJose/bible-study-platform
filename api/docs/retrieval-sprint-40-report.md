# Sprint 40 Retrieval Report

## Scope

Sprint 40 adds conditional knowledge orchestration in the API layer without importing or modifying the knowledge corpus.

- `interest=bible` requests Bible content only.
- `interest=history` requests historical context only.
- `interest=teachings` requests Catholic teaching context only.
- Missing `interest` preserves the full study payload: Bible, history, and teachings.
- Full study retrieval now overlaps history and teachings calls after Bible resolution.

## Implementation

- Added `KnowledgeInterest` and `KnowledgeSourceSelectionPolicy` to keep source-type selection deterministic.
- Added `retrieveMany` to the knowledge client contract and HTTP client for pooled retrieval calls.
- Updated study orchestration so optional interests skip unrelated knowledge service calls and return explicit `not_requested` availability metadata.
- Reused existing Bible, history, and teachings payload builders so direct endpoints keep their public response shape.
- Hardened the HTTP client against transient non-domain 404 responses from the Docker knowledge service while preserving explicit JSON 404 not-found behavior.

## Knowledge Service Call Counts

Expected API-to-knowledge call counts:

| Endpoint | Expected calls | Calls |
| --- | ---: | --- |
| `/bible?book=John&chapter=1` | 1 | Bible reference |
| `/history?book=John&chapter=1&verse=1` | 1 | History retrieve |
| `/teachings?book=John&chapter=1&verse=1` | 1 | Teachings retrieve |
| `/study?book=John&chapter=1&verse=1` | 3 | Bible reference, history retrieve, teachings retrieve |
| `/study?book=John&chapter=1&verse=1&interest=bible` | 1 | Bible reference |
| `/study?book=John&chapter=1&verse=1&interest=history` | 1 | History retrieve |
| `/study?book=John&chapter=1&verse=1&interest=teachings` | 1 | Teachings retrieve |

Feature tests assert the one-call and three-call cases with `Http::assertSentCount`.

## Performance Snapshot

Sprint 39 baseline:

| Endpoint | HTTP | Time |
| --- | ---: | ---: |
| `/bible?book=John&chapter=1` | 200 | 20.3s |
| `/history?book=John&chapter=1&verse=1` | 200 | 20.5s |
| `/teachings?book=John&chapter=1&verse=1` | 200 | 25.3s |
| `/study?book=John&chapter=1&verse=1` | 200 | 35.5s |

Sprint 40 Docker sweep after cache clear:

| Endpoint | HTTP | Time | Notes |
| --- | ---: | ---: | --- |
| `/bible?book=John&chapter=1` | 404 | 5.46s | Docker knowledge service intermittently returned 404 for an existing `John 1` reference. |
| `/history?book=John&chapter=1&verse=1` | 200 | 12.89s | Improved from Sprint 39 baseline. |
| `/teachings?book=John&chapter=1&verse=1` | 200 | 6.48s | Improved from Sprint 39 baseline. |
| `/study?book=John&chapter=1&verse=1` | 200 | 14.96s | Improved from 35.5s through pooled history/teachings retrieval. |
| `/study?book=John&chapter=1&verse=1&interest=bible` | 200 | 7.41s | Single Bible call. |
| `/study?book=John&chapter=1&verse=1&interest=history` | 200 | 2.66s | Single history retrieve call. |
| `/study?book=John&chapter=1&verse=1&interest=teachings` | 200 | 6.63s | Single teachings retrieve call. |

The API container client probe for the same Bible reference succeeded immediately before the sweep, and `/study?interest=bible` succeeded during the same sweep. The standalone `/bible` 404 is therefore recorded as Docker runtime instability rather than an intended API outcome.

## Corpus Counts

Before and after counts matched exactly:

| Metric | Before | After |
| --- | ---: | ---: |
| documents | 37,204 | 37,204 |
| bible_verses | 35,860 | 35,860 |
| bible_chapters | 1,334 | 1,334 |
| catechism | 7 | 7 |
| church_father | 3 | 3 |
| embeddings | 37,204 | 37,204 |
| dimensions | 384 | 384 |
| graph_nodes | 37,204 | 37,204 |
| graph_edges | 0 | 0 |

## Verification

- `php artisan test --compact tests\Feature\BibleApiTest.php`: 26 passed, 138 assertions.
- `php artisan test --compact`: 45 passed, 209 assertions.
- `vendor\bin\pint --dirty --format agent`: pass.
- `git diff --check`: pass.
- `.\vendor\bin\phpstan analyse --memory-limit=1G`: not runnable; this API checkout has no `vendor/bin/phpstan` executable.
- Docker API cache clear: pass.
- Docker knowledge DB counts: unchanged.

## Decision

Conditional API orchestration is implemented and covered by tests. Production-style Docker timing shows the target reduction for default study and single-interest calls, but standalone Bible Docker verification is not fully certifiable until the intermittent knowledge service 404 for an existing `John 1` reference is resolved.

