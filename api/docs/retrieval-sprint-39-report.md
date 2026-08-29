# Retrieval Sprint 39 Report

## Executive Decision

CONDITIONAL GO because the integration, tests, Docker service-to-service checks, and corpus count verification pass, but PHPStan cannot be executed in this checkout because no PHPStan binary is installed in `vendor/bin`.

## Existing API Architecture

The four public frontend endpoints were already in `routes/api.php`: `/bible`, `/history`, `/teachings`, and `/study`. They returned `success/data` JSON through `ApiResponse`. The old implementation read Bible, historical context, and teachings from local Mongo repository services.

## Existing Knowledge Documents Architecture

`knowledge_documents` exposes `GET /api/v1/knowledge/reference/{reference}`, `GET /api/v1/knowledge/search`, `POST /api/v1/knowledge/retrieve`, and AI endpoints. Reference resolution prefers the configured canonical Bible source and preserves document source metadata.

## Endpoint Mapping

`/bible` now uses filtered reference resolution for `bible_chapter`.

`/history` now uses retrieval constrained to historical/commentary-capable source types.

`/teachings` now uses retrieval constrained to Catholic teaching source types and reports availability.

`/study` now composes Bible, history, and teachings services from the API application layer.

## Implementation Notes

Bible chapter documents prefer structured `metadata.verses`; chapter content parsing is retained only as a compatibility fallback. History and teachings do not fabricate data. Empty retrieval context returns empty `items` and null summaries.

## Reference Handling

`ScriptureReferenceBuilder` centralizes canonical book normalization and reference construction for chapter and verse references, including deuterocanonical and numbered-book names.

## Source Selection And Citations

Douay-Rheims is the default Bible source via `BIBLE_DEFAULT_VERSION=drb`. Returned document `reference`, `source_name`, `source_type`, and selected metadata are preserved in public payloads.

## Docker Communication

The API Docker app uses `KNOWLEDGE_SERVICE_URL=http://knowledge-documents` and joins the `knowledge_documents_knowledge` external network. The knowledge service nginx container publishes the `knowledge-documents` alias.

## Frontend Compatibility

Frontend callers still call only `/bible`, `/history`, `/teachings`, and `/study`. Existing fields used by stores remain: Bible `verses`, history `items`, teachings `items`, and composed study `bible/history/teachings`.

## Performance

No broad cache was introduced. Measured through the local API nginx against Docker `knowledge_documents`: `/bible` John 1 was about 20.3s, `/history` John 1:1 about 20.5s, `/teachings` John 1:1 about 25.3s, `/study` John 1:1 about 35.5s, and `/bible` Tobit 1 about 7.7s. `/study` currently performs one Bible reference call and two retrieval calls sequentially.

## Security And Error Handling

Query validation remains at the API boundary. Knowledge service failures are mapped to sanitized 400 or 503 responses. Structured logs record operation, reference, success/failure, status, latency, result count, request ID, and safe filters.

## Tests

API feature tests fake the knowledge service and verify `/bible`, `/history`, `/teachings`, `/study`, missing parameters, invalid chapter/verse, 4xx, 5xx, malformed response, empty results, and Tobit reference construction. `php artisan test --compact` passed with 35 tests and 149 assertions.

## PHPStan

Blocked: `vendor/bin/phpstan` is not present and `composer exec phpstan analyse -- --memory-limit=1G` reports that `phpstan` is not recognized.

## Pint

Passed: `vendor/bin/pint --dirty --format agent`.

## Diff Check

Passed: `git diff --check`.

## Production Before/After

No corpus import, graph rebuild, embedding regeneration, or production data mutation was performed. Live Docker Postgres counts after implementation matched the sprint baseline:

Documents 37,204; Bible verses 35,860; Bible chapters 1,334; CCC 7; Church Fathers 3; Embeddings 37,204; Dimensions 384; Graph nodes 37,204; Graph edges 0.

## CCC Status

CCC remains paused/unavailable pending copyright permission.

## Church Fathers Status

Church Fathers remain provenance-blocked/limited.

## Remaining Risks

Real Docker verification depends on both compose projects running and sharing the `knowledge_documents_knowledge` network. The historical and teaching retrieval mappings are intentionally conservative and may return limited results until approved non-Bible sources are expanded.

## Exact Next Step

Run the API container against the live `knowledge_documents` Docker stack and verify `/bible?book=John&chapter=1`, `/teachings?book=John&chapter=1&verse=1`, and `Tobit 1:1` through the actual API gateway.
