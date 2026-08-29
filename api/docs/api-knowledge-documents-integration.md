# API Knowledge Documents Integration

## Architecture

The frontend continues to call the `api` service only. The `api` service now acts as the public gateway for reader endpoints and calls `knowledge_documents` over HTTP through `KnowledgeServiceClientInterface`.

`knowledge_documents` remains responsible for Scripture documents, retrieval, source metadata, citations, and deterministic reference resolution. The API does not query the knowledge service database directly and does not duplicate the corpus.

## Endpoint Mapping

`GET /bible?book=<book>&chapter=<chapter>` resolves a chapter reference such as `John 1` through `GET /api/v1/knowledge/reference/{reference}` with `source_type=bible_chapter` and `translation=douay_rheims`.

`GET /history?book=<book>&chapter=<chapter>&verse=<verse>` calls `POST /api/v1/knowledge/retrieve` with deterministic historical/commentary routing. It requests `commentary`, `church_father`, and `article` source types for the supplied Scripture reference.

`GET /teachings?book=<book>&chapter=<chapter>&verse=<verse>` calls `POST /api/v1/knowledge/retrieve` with Catholic teaching routing. It requests `catechism`, `church_father`, `papal_document`, and `council_document` source types and reports requested, available, and unavailable types.

`GET /study?book=<book>&chapter=<chapter>&verse=<verse>` composes the same provider services used by `/bible`, `/history`, and `/teachings`; it does not call the public API endpoints internally.

## Reference Construction

`App\Application\Bible\Services\ScriptureReferenceBuilder` is the single API-side reference builder. It normalizes spaces, punctuation separators, numeric books, Douay book aliases, deuterocanonical books, and canonical names such as `Song of Songs`, `Sirach`, `Tobit`, `Judith`, `1 Maccabees`, `2 Maccabees`, `1 John`, `2 John`, and `3 John`.

## Source Selection

The canonical Bible source is Douay-Rheims. API defaults use `BIBLE_DEFAULT_VERSION=drb`, mapped to the knowledge service translation value `douay_rheims`.

The API preserves returned `source_name`, `source_type`, `reference`, translation, license, and source URL metadata where present.

## Availability And Errors

Missing Bible chapters return the existing public 404 contract. Missing historical or teaching context returns the existing empty payload shape.

Knowledge service 4xx responses are mapped to controlled 400 responses. Connection failures, timeouts, 5xx responses, and malformed responses are mapped to controlled 503 responses without exposing raw downstream details.

## Docker Networking

Inside Docker, the API uses `KNOWLEDGE_SERVICE_URL=http://knowledge-documents`. The knowledge service nginx container exposes the `knowledge-documents` alias on the `knowledge_documents_knowledge` Docker network, and the API app joins that external network.

## Security

The API validates public query parameters before outbound calls, never accepts user-controlled service URLs, uses configured timeouts, and sends only safe filters to `knowledge_documents`. It does not bypass the knowledge service AI security, provider policy, PII handling, or retrieval limits.

## Future Sources

CCC and Church Fathers remain frozen/provenance-blocked. The response availability metadata lets `/teachings` and `/study` use those sources later when approved data exists, without pretending unavailable data is present today.
