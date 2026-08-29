# Church Fathers Source Acquisition Report

Generated: 2026-08-28T10:43:48+00:00

## 1. Executive decision
BLOCKED - PROVENANCE

## 2. Selected Fathers
Initial priority: Clement of Rome, Ignatius of Antioch, Polycarp of Smyrna, Justin Martyr, Irenaeus of Lyons, Cyprian of Carthage, Athanasius, Basil the Great, Gregory Nazianzen, Cyril of Jerusalem, Ambrose, Jerome, Augustine, John Chrysostom, Leo the Great.

## 3. Selected works
Candidate sources are documented in docs/source-manifests/church-fathers-initial-public-domain-candidates.json. No corpus files are staged yet.

## 4. Source candidates reviewed
- Library of Congress / Internet Archive scans of Ante-Nicene Fathers and Nicene/Post-Nicene Fathers historical editions.
- CCEL machine-readable editions as a possible convenience source, pending transcription-rights review.
- New Advent and other web editions rejected for acquisition until independent underlying-edition and site-transcription rights are verified.

## 5. Exact source/edition
unknown

## 6. Translator/editor
Roberts, Donaldson, Coxe, Schaff, Wace, and volume-specific historical translators/editors require per-volume capture before import.

## 7. Copyright/public-domain evidence
unknown

## 8. Provenance status
- Verification: requires_verification
- Import allowed: false

## 9. Corpus size
- Files: 0
- Fathers found: 0
- Works found: 0
- Records found: 0

## 10. Structure
Normalized records preserve father, father_id, work, work_id, section, title, text, source_reference, edition, translator, and metadata.

## 11. Metadata
Metadata supports volume, editor, publication_year, publisher, language, original_language, topics, scripture_references, catechism_references, church_father_references, cross_references, license, license_url, source_url, and acquisition_url.

## 12. Scripture-reference handling
Explicit scripture references are preserved as metadata only. No graph edges are generated in this sprint.

## 13. Existing-data compatibility
{
    "existing_church_father_documents": 3,
    "existing_source_names": [
        "St. Augustine, Confessions",
        "St. Thomas Aquinas, Catena Aurea"
    ],
    "reference_collisions": [],
    "future_requirement": "Full Church Fathers import should preserve father/work/section/source identity so legacy patristic records remain distinguishable."
}

## 14. Security considerations
No production documents, embeddings, retrieval behavior, graph records, agents, or CCC status were modified.

## 15. Tests
See sprint final report.

## 16. Static analysis
See sprint final report.

## 17. Docker verification
See sprint final report.

## 18. Files changed
See sprint final report.

## 19. Remaining risks
- Exact files, checksums, and source-version pins are not recorded because no corpus source was acquired/staged.
- Digital transcription rights must be verified separately from historical edition copyright status.
- Existing importer currently supports only a subset of the 15 priority Fathers.

## 20. Exact next step
Manually select a specific public-domain historical edition scan/OCR set, record exact source URLs and checksums, then stage a small normalized sample under storage/app/imports/staging/church-fathers/ for audit.
