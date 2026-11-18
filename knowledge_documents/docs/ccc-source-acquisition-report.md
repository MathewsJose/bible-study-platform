# CCC Source Acquisition Report

Updated: 2026-11-18

## Result

The local CCC dataset and database now contain all 2,865 numbered paragraphs. The 100 paragraphs omitted from the user-provided PDF (74-141 and 166-197) were supplemented from the official Vatican Catechism archive, linked by the user. The original PDF remains staged alongside the extracted dataset.

## Coverage and structure

- Paragraphs: 2,865 of 2,865
- Missing, duplicate, malformed, or empty paragraphs: 0
- Hierarchy coverage: 2,865 paragraphs
- Parts: 5; sections: 12; chapters: 4; articles: 12
- Database Scripture references: 129
- Database embeddings: 0 (0%)

## Sources and provenance

- User-provided PDF: `storage/app/imports/staging/catechism/ccc/source/Catechism-of-the-CatholicChurch-2nd-Edition.pdf`
- Official archive pages used for the omitted paragraphs are staged under `storage/app/imports/staging/catechism/ccc/source/vatican-pages/`.
- Source identity and license review remain incomplete. The configured inventory continues to mark the CCC as `permission_required`, `requires_verification`, and `import_allowed=false`.
- The local import used a per-process development override for the user's personal-use dataset. No persistent provenance setting was changed. Do not redistribute the corpus based on this import.

## Remaining work

- Verify rights and pin the exact edition before any broader use or redistribution.
- Generate embeddings after the local embedding service is available.
- Review extracted text fidelity against the source; completeness counts alone do not establish transcription accuracy.

## Verification

`knowledge:ccc-audit --format=table` found all 2,865 paragraphs with zero missing, duplicate, malformed, or empty records. The audit remains blocked only by provenance status.
