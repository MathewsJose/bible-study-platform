# Sprint 37 - Catholic Knowledge Retrieval Integration and Evaluation

## 1. Executive Decision

PASS

## 2. Objective

Evaluate the current Catholic retrieval architecture after the full Douay-Rheims import and deterministic Scripture routing work.

## 3. Production Impact

No corpus import, embedding generation, graph rebuild, production routing default change, API contract change, agent change, MCP change, or evaluation threshold change was performed by this experiment.

## 4. Dataset

- Version: `catholic-retrieval-integration-v1`
- Checksum: `e041cbf33d285f2be4b3551751acbf2d0e468f808845b77b60eab3739c619797`
- Questions: `156`
- Valid: `156`

## 5. Dataset Validation

- Valid: `true`
- Duplicate questions: `0`
- Missing references: `0`
- Malformed references: `0`
- Unsupported source types: `0`
- Missing categories: `0`

## 6. Category Distribution

| Item | Count |
| --- | ---: |
| baptism | 6 |
| christology | 8 |
| church_father | 6 |
| deuterocanonical | 14 |
| doctrinal_semantic | 8 |
| ecclesiology | 8 |
| eucharist | 8 |
| exact_reference | 20 |
| general_semantic | 8 |
| mary | 8 |
| multi_reference | 8 |
| prayer | 8 |
| reference_contextual | 12 |
| resurrection | 6 |
| sacramental | 8 |
| salvation | 8 |
| scripture_interpretation | 6 |
| trinity | 6 |

## 7. Route Distribution

| Item | Count |
| --- | ---: |
| doctrinal_semantic | 36 |
| exact_reference | 34 |
| general_semantic | 66 |
| reference_contextual | 20 |

## 8. Evaluation Matrix

Modes: `production_baseline`, `scripture_router`, `vector`, `lexical`, `hybrid`.

## 9. Overall Metrics

| Mode | K | Questions | Hit Rate | Precision | Recall | MRR | NDCG | Source Coverage | Citation Integrity | Avg | P95 |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| production_baseline | k5 | 156 | 0.339744 | 0.073077 | 0.304487 | 0.256731 | 0.254823 | 0.866453 | 1.000000 | 125 ms | 139 ms |
| production_baseline | k10 | 156 | 0.416667 | 0.045673 | 0.384615 | 0.279617 | 0.291362 | 0.876068 | 1.000000 | 127 ms | 145 ms |
| scripture_router | k5 | 156 | 0.679487 | 0.319231 | 0.637821 | 0.587393 | 0.583058 | 0.872863 | 1.000000 | 143 ms | 231 ms |
| scripture_router | k10 | 156 | 0.717949 | 0.273077 | 0.679487 | 0.592448 | 0.596603 | 0.878205 | 1.000000 | 141 ms | 221 ms |
| vector | k5 | 156 | 0.333333 | 0.070513 | 0.294872 | 0.245192 | 0.242002 | 0.861111 | 1.000000 | 28 ms | 31 ms |
| vector | k10 | 156 | 0.403846 | 0.043590 | 0.365385 | 0.255365 | 0.266324 | 0.875000 | 1.000000 | 30 ms | 33 ms |
| lexical | k5 | 156 | 0.006410 | 0.001282 | 0.003205 | 0.006410 | 0.003930 | 0.080128 | 0.282051 | 99 ms | 120 ms |
| lexical | k10 | 156 | 0.006410 | 0.000641 | 0.003205 | 0.006410 | 0.003930 | 0.080128 | 0.282051 | 95 ms | 112 ms |
| hybrid | k5 | 156 | 0.333333 | 0.070513 | 0.294872 | 0.245192 | 0.242002 | 0.861111 | 1.000000 | 136 ms | 176 ms |
| hybrid | k10 | 156 | 0.403846 | 0.043590 | 0.365385 | 0.255365 | 0.266324 | 0.875000 | 1.000000 | 136 ms | 151 ms |

## 10. Category Metrics

Category metrics are available in command JSON output under `category_metrics`.

## 11. Source-Aware Metrics

Source-aware diagnostics are available in command JSON output under `source_metrics`.

## 12. Failure Taxonomy

| Mode | Failure Type | Count |
| --- | --- | ---: |
| production_baseline | semantic_retrieval_failure | 15 |
| scripture_router | multi_reference_failure | 1 |
| scripture_router | semantic_retrieval_failure | 12 |
| scripture_router | source_confusion | 2 |
| vector | semantic_retrieval_failure | 15 |
| lexical | insufficient_context | 7 |
| lexical | lexical_retrieval_failure | 3 |
| lexical | source_confusion | 5 |
| hybrid | semantic_retrieval_failure | 15 |

## 13. Exact Reference Checks

| Reference | Found | Count | Default Source |
| --- | --- | ---: | --- |
| John 1:1 | yes | 2 | Douay-Rheims Bible |
| John 1:14 | yes | 2 | Douay-Rheims Bible |
| John 3:16 | yes | 1 | Douay-Rheims Bible |
| John 6:51 | yes | 1 | Douay-Rheims Bible |
| Tobit 1:1 | yes | 1 | Douay-Rheims Bible |
| Judith 1:1 | yes | 1 | Douay-Rheims Bible |
| Wisdom 1:1 | yes | 1 | Douay-Rheims Bible |
| Sirach 1:1 | yes | 1 | Douay-Rheims Bible |
| Baruch 1:1 | yes | 1 | Douay-Rheims Bible |
| 1 Maccabees 1:1 | yes | 1 | Douay-Rheims Bible |
| 2 Maccabees 1:1 | yes | 1 | Douay-Rheims Bible |

## 14. Scripture Router Validation

The Sprint 37 command evaluates scripture routing in isolation as `scripture_router`. It does not enable `retrieval.scripture_router.enabled`.

## 15. Vector Retrieval

Vector retrieval metrics are reported separately and use the current configured embedding provider and stored 384-dimensional embeddings.

## 16. Lexical Retrieval

Lexical retrieval metrics are reported separately through the existing full text search service.

## 17. Hybrid Retrieval

Hybrid retrieval metrics are reported separately through the existing hybrid search service and unchanged weights.

## 18. Production Baseline

The production baseline uses `RetrievalEngine` with the existing `search` profile and current feature flags.

## 19. CCC Status

PAUSED - evaluate only against the existing small CCC corpus.

## 20. Church Father Status

BLOCKED for new acquisition - evaluate only against the existing small Church Father corpus.

## 21. Corpus Gap Analysis

- Missing reference groups: `0`
- Likely corpus-gap failures in sampled failure examples: `0`

## 22. Production State Before

```json
{
    "documents": 37204,
    "bible_verses": 35860,
    "bible_chapters": 1334,
    "catechism": 7,
    "church_fathers": 3,
    "embedded_documents": 37204,
    "embedding_dimensions": {
        "384": 37204
    },
    "source_names": {
        "Baltimore Catechism": 2,
        "Bible": 51,
        "Catechism of the Catholic Church": 5,
        "Douay-Rheims Bible": 37143,
        "St. Augustine, Confessions": 1,
        "St. Thomas Aquinas, Catena Aurea": 2
    },
    "graph_nodes": 37204,
    "graph_edges": 0
}
```

## 23. Production State After

```json
{
    "documents": 37204,
    "bible_verses": 35860,
    "bible_chapters": 1334,
    "catechism": 7,
    "church_fathers": 3,
    "embedded_documents": 37204,
    "embedding_dimensions": {
        "384": 37204
    },
    "source_names": {
        "Baltimore Catechism": 2,
        "Bible": 51,
        "Catechism of the Catholic Church": 5,
        "Douay-Rheims Bible": 37143,
        "St. Augustine, Confessions": 1,
        "St. Thomas Aquinas, Catena Aurea": 2
    },
    "graph_nodes": 37204,
    "graph_edges": 0
}
```

## 24. Production Safety

- Corpus unchanged: `true`
- Router flag enabled: `false`

## 25. Latency

Latency summaries are command-level measurements. They are useful for regression comparison but are not production SLOs.

## 26. Strongest Findings

- Scripture router Hit@5: `0.679487`.
- Scripture router MRR@5: `0.587393`.
- Production baseline Hit@5: `0.339744`.
- Absolute Hit@5 lift over production baseline: `0.339743`.
- Citation integrity for scripture router: `1.000000`.

## 27. Weakest Findings

- Lexical-only Hit@5: `0.006410`, which remains unsuitable as a standalone retrieval path for this dataset.
- Scripture router failed questions at K5: `50`.
- Multi-reference and broader doctrinal questions remain weaker than deterministic exact-reference routing.
- The tiny CCC and Church Father corpora limit cross-source Catholic retrieval conclusions.

## 28. Risks

The current non-Bible corpus remains intentionally small, so CCC and Church Father retrieval failures may reflect corpus gaps rather than ranking defects.

## 29. Compatibility

The experiment is additive and does not change public endpoints, production retrieval defaults, import behavior, graph behavior, answer generation, agents, MCP, security, replay, or LLM gateway behavior.

## 30. Verification

See the final Sprint 37 response for executed test, PHPStan, Pint, diff, Docker, and evaluation commands.

## 31. Recommended Sprint 38

Use this benchmark to decide whether to keep deterministic Scripture routing as the production exact-reference path while leaving contextual and doctrinal expansion experimental.
