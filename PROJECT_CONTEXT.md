# Project Context for AI Handoff

## Purpose

Bible Study Platform is a monorepo for a scripture reader and study application. It combines a reader UI with a core API and a separate theological knowledge service for document retrieval, citations, and optional AI features.

## Repository map

- `frontend/` — Nuxt 4 / Vue 3 app with Pinia and Tailwind CSS. The reader UI calls the Core API; it can use local sample data when no API base URL is configured. There are also legacy-looking Vue entry/router files in `src/`, so inspect `nuxt.config.ts` and current routes before changing frontend structure.
- `api/` — Laravel 13 Core API. It serves reader endpoints and acts as the boundary between the frontend and the knowledge service. The API uses MongoDB-related persistence in the wider application and HTTP integration for knowledge retrieval.
- `knowledge_documents/` — Laravel 13 knowledge service. It owns theological documents, source provenance, PostgreSQL/pgvector search and retrieval, import/audit workflows, and optional AI/agent capabilities.
- `guideline.md` — Root engineering and architecture guidance.
- `knowledge_documents/AGENTS.md` — Additional Laravel/Boost guidance for that service; it refers back to the root guideline.
- `README.md`, `USER_GUIDE.md`, and service READMEs — useful orientation, but some details may be stale. Confirm behavior against code/config before relying on them.

## Architecture and boundaries

Typical reader flow:

```text
Nuxt frontend -> Core API -> Knowledge Service -> PostgreSQL/pgvector
```

The frontend should call the Core API only. The Core API must not query the knowledge service database directly; it uses the application-layer knowledge client contract and configured HTTP client. The knowledge service owns its document corpus, retrieval, source metadata, and citations.

Both Laravel services use layered/clean architecture conventions: HTTP/controllers at the boundary, application services/use cases for orchestration, domain concepts/contracts for business rules, and infrastructure adapters for persistence and external services. Follow sibling code and the root guideline when editing.

Core reader endpoints include:

- `GET /bible?book=...&chapter=...&version=...`
- `GET /history?book=...&chapter=...&verse=...`
- `GET /teachings?book=...&chapter=...&verse=...`
- `GET /study?book=...&chapter=...&verse=...&interest=...`

Knowledge integration endpoints are exposed through the Core API under `/v1/knowledge/*`; the downstream Knowledge Service has `/api/v1/knowledge/*` routes. See `README.md` and `api/docs/api-knowledge-documents-integration.md` for the documented map, then verify routes in code.

## Current implementation state

At handoff creation, branch is `master`, HEAD is `681ebe8` (`Add retrieval source selection and evaluation`), and the worktree was clean before adding this document.

Recent work is focused on retrieval integration and evaluation:

- Sprint 39 connected the Core API reader endpoints to the Knowledge Service.
- Sprint 40 added conditional study interests (`bible`, `history`, `teachings`), parallel history/teaching retrieval in the default study flow, and related call-count tests. Details: `api/docs/retrieval-sprint-40-report.md`.
- The latest commit added an API knowledge-source selection policy and a Sprint 37 retrieval evaluation experiment/dataset/report. Inspect the commit and files for implementation specifics.
- Sprint 40's report records an intermittent Docker-only 404 from the standalone Bible endpoint for an existing `John 1` reference, while a neighboring probe and `/study?interest=bible` succeeded. Treat it as an unresolved runtime observation, not intended API behavior.
- The report says corpus counts were unchanged: 37,204 documents, 35,860 Bible verses, 1,334 Bible chapters, 7 catechism documents, 3 Church Father documents, 37,204 embeddings at 384 dimensions, and 0 graph edges. Recheck any live environment before making data-changing decisions.
- CCC corpus acquisition remains paused pending copyright permission. Church Fathers corpus expansion is provenance-blocked: the audit/reporting code does not establish redistribution rights. Do not import text based only on ancient authorship, website availability, or public-domain claims about an edition; verify exact source files, edition/translation, license evidence, and checksums.

## Important development rules

- Read `guideline.md` before significant changes and applicable nested instructions (especially `knowledge_documents/AGENTS.md`).
- Preserve service boundaries; do not bypass the Knowledge Service from the frontend or duplicate corpus data in the Core API.
- Keep document source attribution, references, licensing/provenance metadata, and safe error behavior intact.
- Do not claim automated retrieval/evaluation proves theological truth. It is engineering/regression evidence only.
- Avoid logging secrets, API keys, raw sensitive prompts, or unnecessary user content.
- Do not change dependencies or make broad data/import operations without a clear task and review of the relevant workflow.
- The `knowledge_documents` guidance requires checking Laravel documentation before Laravel code changes, and Pint for modified PHP files. Follow the user's task-specific instructions if they differ.

## Useful commands

From repo root:

```bash
npm run frontend:dev
npm run frontend:test
npm run frontend:check
npm run api:dev
npm run api:test
npm run knowledge:dev
npm run knowledge:test
```

Service-specific commands:

```bash
cd api
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

```bash
cd knowledge_documents
php artisan test --compact
vendor/bin/pint --dirty --format agent
composer analyse
```

The repo provides separate Docker Compose stacks under `api/` and `knowledge_documents/`. The documented local ports are Core API `80` (Docker; local Artisan commonly `8000`) and Knowledge Service `8080` (local Artisan commonly `8001`). Docker networking/env values can differ by checkout; inspect `.env.example` and compose config. The API-to-knowledge Docker URL has been documented as `http://knowledge-documents` on the shared `knowledge_documents_knowledge` network; local host access has also used `http://host.docker.internal:8080`.

## Suggested first steps for the next model

1. Read this file, `guideline.md`, and any applicable nested `AGENTS.md`/`CLAUDE.md` instructions.
2. Check `git status`, current branch/HEAD, and the relevant implementation plus tests before editing.
3. For retrieval work, start with `api/docs/retrieval-sprint-40-report.md`, `api/docs/api-knowledge-documents-integration.md`, and the latest retrieval experiment report in `knowledge_documents/docs/`.
4. Reproduce live Docker behavior only when the task concerns runtime integration; distinguish runtime/container observations from unit or feature-test behavior.
5. Do not infer that a documented check ran in the current session. Report only checks actually executed.

## Handoff note

This document is a navigation aid, not a substitute for source code or service-specific instructions. Sprint reports capture historical snapshots; current behavior may have changed since they were written.
