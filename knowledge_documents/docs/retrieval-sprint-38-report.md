# Sprint 38 - Church Fathers Corpus Acquisition

Generated: 2026-08-29T11:08:44+00:00

## 1. Executive Decision
BLOCKED - PROVENANCE

## 2. CCC Freeze Confirmation
CCC acquisition and implementation are intentionally paused pending copyright permission.

## 3. Church Fathers Scope
Initial priority: Clement of Rome, Ignatius of Antioch, Polycarp of Smyrna, Justin Martyr, Irenaeus of Lyons, Cyprian of Carthage, Athanasius, Basil the Great, Gregory Nazianzen, Cyril of Jerusalem, Ambrose, Jerome, Augustine, John Chrysostom, Leo the Great.

## 4. Sources Investigated
| Source | Status | License | Import Allowed | Notes |
| --- | --- | --- | --- | --- |
| Ante-Nicene Fathers | requires_manual_verification | Historical print edition appears to be public domain in the United States because of publication date; exact digital transcription/OCR rights and source files remain unverified. | false | Good candidate for early Fathers if exact Internet Archive/Library scan files are pinned and OCR provenance is reviewed. |
| Nicene and Post-Nicene Fathers, Series I | requires_manual_verification | Historical print edition appears to be public domain in the United States because of publication date; CCEL lists Early Church Fathers rights as Public Domain, but exact per-volume files and transcription provenance must be verified before import. | false | Potential initial corpus for Augustine and John Chrysostom after exact files, checksums, and rights evidence are manually approved. |
| Nicene and Post-Nicene Fathers, Series II | requires_manual_verification | Historical print edition appears to be public domain in the United States because of publication date; Wikisource and CCEL licensing/transcription status must be reviewed per exact file before import. | false | Strong doctrinal candidate for Athanasius, Basil, Gregory Nazianzen, Cyril, Ambrose, Jerome, Leo, and Gregory after exact source files are pinned. |
| Early Church Fathers v2.0 | promising_but_blocked | Site states files are public domain and may be copied freely; project still requires manual verification of exact digital files and source lineage before import. | false | Web transcription collection derived from the historical Fathers series |
| A Library of Fathers of the Holy Catholic Church, Anterior to the Division of the East and West | requires_manual_verification | Wikimedia Commons record labels the scanned historical volume public domain; exact volume selection, OCR/transcription rights, and machine-readable structure require verification. | false | Useful Catholic-framed historical edition candidate, but not yet selected because machine-readable normalization source is not pinned. |

## 5. Selected Sources
No source is approved or selected for import.

## 6. Rejected Sources
- New Advent: Useful for reading and comparison, but this sprint does not use the website copyright statement as redistribution evidence for full-corpus acquisition.
- CCEL machine-readable editions: Promising technical source; must verify per-book copyright page, exact downloadable files, and transcription/republishing terms before import.
- Wikisource text: Useful public-domain indicator, but CC BY-SA site text terms and edition mapping require explicit review before using as normalized corpus source.
- Internet Archive scans without per-item rights review: Internet Archive availability alone is not permission; each item uploader rights statement and source scan/OCR provenance must be reviewed.

## 7. Provenance Evidence
- Do not import until exact files are staged and checksummed.
- Do not infer public-domain status from the ancient author; verify the specific English translation, edition, and digital transcription.
- No candidate has been manually approved for import in this sprint.
- Redistribution permission has not been established for a complete normalized Church Fathers corpus.
- Codex has not made a legal determination.
- CCC acquisition remains paused.

## 8. Licensing Status
unknown

## 9. Acquisition Status
- Files discovered: 0
- Files validated: 0
- Failed files: 0

## 10. Corpus Structure
- Fathers expected: 15
- Fathers found: 0
- Works found: 0
- Records found: 0

## 11. Normalization
Normalized records preserve father, father_id, work, work_id, section, title, text, source_reference, edition, translator, and metadata. No graph edges are generated in this sprint.

## 12. Checksums
- Source checksum: unknown
- Normalized checksum: 4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945

## 13. Existing-Data Compatibility
```json
{
    "existing_church_father_documents": 3,
    "existing_source_names": [
        "St. Augustine, Confessions",
        "St. Thomas Aquinas, Catena Aurea"
    ],
    "reference_collisions": [],
    "future_requirement": "Full Church Fathers import should preserve father/work/section/source identity so legacy patristic records remain distinguishable."
}
```

## 14. Import Readiness
- Verification: requires_verification
- Import allowed: false
- Technical complete: false
- Import ready: false

## 15. Production Safety
No production documents, embeddings, retrieval behavior, graph records, agents, MCP, security policy, Core API contract, or CCC provenance status were modified.

## 16. Tests
See sprint final response.

## 17. PHPStan
See sprint final response.

## 18. Pint
See sprint final response.

## 19. Diff Check
See sprint final response.

## 20. Docker Verification
See sprint final response.

## 21. Remaining Risks
- Exact files, checksums, and source-version pins are not recorded because no corpus source was acquired/staged.
- Digital transcription rights must be verified separately from historical edition copyright status.
- Existing importer currently supports only a subset of the 15 priority Fathers.

## 22. Exact Next Step
Manually provide or approve one exact Church Fathers digital source package, including source URLs, edition, translator/editor, license/copyright evidence, and checksums. Then stage a small normalized sample under storage/app/imports/staging/church-fathers/ and rerun php artisan knowledge:church-fathers-audit --write-report.
