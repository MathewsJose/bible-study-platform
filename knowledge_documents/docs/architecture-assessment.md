# Knowledge Service Architecture Assessment

Assessment date: 2026-11-27. This is based on repository inspection; runtime database state was not available during the assessment.

## Existing responsibilities

- `knowledge_documents` owns the knowledge corpus, provenance, embeddings, PostgreSQL/pgvector persistence, semantic and lexical search, hybrid retrieval, answer generation, citations, evaluation, and agent execution records.
- The Core API owns reader-facing orchestration and its MongoDB repositories for Bible verses, history, and teachings. The frontend calls the Core API; knowledge retrieval crosses the HTTP integration boundary.
- MongoDB remains the application data store for the Core API. The Knowledge Service uses PostgreSQL as its own store. No MongoDB document lookup is currently part of the Knowledge Service retrieval engine.
- The Knowledge Service supports configurable local and OpenAI embedding providers. The checked-in Compose defaults select the local embedding service and a 384-dimensional MiniLM model; existing migrations include a vector dimension resize. Runtime configuration/database state must still be verified.

## Existing capabilities

- Document CRUD, full-text, semantic and hybrid search, reference resolution, related-document lookup, integration retrieval, answer generation, citation building, evaluation endpoints, and rate-limited AI/retrieval routes exist.
- Embedding generation records model/provider/dimensions and status on knowledge documents. PostgreSQL vector search is implemented through the embedding repository.
- Retrieval profiles, reranking, graph relationships, evaluation questions/runs, answer diagnostics, and persisted agent traces/replays already provide significant observability. A separate persistent `rag_runs` history and admin dashboard were not identified in the inspected code.
- MCP requests have bearer-token authentication. The HTTP API routes inspected do not show an administrator authentication/authorization layer; any administrative endpoints must be added behind an explicitly designed authorization boundary.
- Nuxt is a small reader application with Pinia and a Core API client. It does not currently have the proposed admin dashboard or a visible auth flow in the inspected configuration.

## Compatibility and launch risks

- Docker Compose previously published PostgreSQL and pgAdmin on all host interfaces and supplied predictable default passwords. Compose now binds the HTTP, PostgreSQL, and pgAdmin host ports to `127.0.0.1` and requires database/pgAdmin credentials from the local environment. Existing named volumes are unchanged.
- Database connectivity, installed pgvector extension, actual schema/indexes, MongoDB collections, corpus/embedding counts, and migrations could not be verified because Docker Desktop was unavailable.
- Langfuse Cloud is best integrated through OpenTelemetry OTLP/HTTP. Langfuse documents that legacy trace ingestion was sunset on Cloud on 2026-11-16; use its supported OTLP endpoint and do not build against the deprecated ingestion API. [Langfuse API documentation](https://langfuse.com/docs/api-and-data-platform/features/public-api) [OTLP compatibility](https://langfuse.com/faq/all/opentelemetry-logs-metrics-span-links)
- Persistent question history is privacy-sensitive. Before adding it, agree on retention, redaction, access controls, and whether only minimized metadata (rather than raw questions/answers) is stored.

## Recommended implementation sequence

1. Verify Compose and the existing PostgreSQL/pgvector/MongoDB state in a running local stack; inspect current tables/indexes without modifying data.
2. Add an opt-in, failure-isolated OpenTelemetry exporter abstraction for Langfuse Cloud and instrument actual embedding, retrieval, context, and LLM stages.
3. Reuse existing evaluation and agent execution records where they fit; add minimized RAG run history only for gaps, with retention and cross-database IDs treated as opaque strings.
4. Establish an authenticated admin boundary before building paginated diagnostic APIs and Nuxt pages. Do not expose the knowledge service's write endpoints as admin APIs by default.
5. Add tests and operational documentation, then run checks against PostgreSQL/pgvector and the complete local stack.

## Verification status

- Static repository inspection: completed.
- Docker/DB runtime inspection: not run; Docker Desktop daemon was unavailable.
- Migrations, tests, pgvector availability, and live vector retrieval: not verified.

## Local database inspection with pgAdmin

Set `DB_PASSWORD`, `PGADMIN_DEFAULT_EMAIL`, and `PGADMIN_DEFAULT_PASSWORD` in `knowledge_documents/.env` before Compose startup. Use distinct strong passwords. The `.env.example` values are examples only and must be replaced.

Start the existing stack without recreating named volumes:

```bash
docker compose up -d --build
```

Open `http://localhost:5050`. Register a server with host `postgres`, port `5432`, maintenance database equal to `DB_DATABASE` (defaults to `knowledge_service`), username equal to `DB_USERNAME` (defaults to `knowledge`), and password `DB_PASSWORD`. pgAdmin persists its settings in the existing `pgadmin-data` volume. PostgreSQL, pgAdmin, and the API host ports bind to loopback only.

Useful read-only checks in pgAdmin's Query Tool:

```sql
SELECT extname, extversion FROM pg_extension WHERE extname = 'vector';
SELECT table_schema, table_name FROM information_schema.tables WHERE table_schema NOT IN ('pg_catalog', 'information_schema') ORDER BY 1, 2;
SELECT column_name, data_type, udt_name FROM information_schema.columns WHERE table_name = 'knowledge_documents' ORDER BY ordinal_position;
SELECT indexname, indexdef FROM pg_indexes WHERE tablename = 'knowledge_documents' ORDER BY indexname;
```

The migration history declares vector dimensions; inspect the actual `embedding` column/index definitions before comparing to the configured model. For cosine distance, pgvector uses `<=>`; cosine similarity is `1 - (embedding <=> query_vector)`. Never paste real vectors into shared logs or dashboard output. No extension enabling, schema changes, or index rebuilding is performed by this guide.

## Langfuse Cloud tracing

The Knowledge Service uses OpenTelemetry PHP with Langfuse's supported OTLP/HTTP trace endpoint. Tracing is disabled unless `LANGFUSE_ENABLED=true`; configure `LANGFUSE_PUBLIC_KEY`, `LANGFUSE_SECRET_KEY`, and `LANGFUSE_BASE_URL` in the service environment. Create a Langfuse Cloud project, copy its project API keys, then restart the app/queue workers. Do not expose these credentials to Nuxt or commit them. Initial spans cover answer and retrieval operations; attributes intentionally omit question text, answers, and provider secrets. Export failures are isolated from user requests. Langfuse tracing requires outbound HTTPS when enabled. The API base endpoint follows the current OTLP endpoint and v4 ingestion header; no deprecated ingestion API is used.
