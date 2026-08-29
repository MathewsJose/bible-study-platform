# CCC Source Acquisition Report

Generated: 2026-08-28T10:07:46+00:00

## 1. Executive decision
BLOCKED - PROVENANCE

## 2. Selected source
- Name: Catechism of the Catholic Church
- Edition: English translation for the United States of America with 1997 Editio Typica modifications
- Language: en

## 3. Alternative candidates
- Official USCCB/Vatican online text: authoritative, but full-corpus reuse requires manual permission verification.
- Community JSON transcriptions: technically convenient, but provenance/licensing is not sufficient for production import.

## 4. Repository/source URL
https://www.usccb.org/catechism-of-the-catholic-church

## 5. Exact version/commit
Requires manual pin before import.

## 6. License evidence
- License: Copyrighted text; USCCB/Holy See permission guidance requires written permission for uses over 5,000 words. No full-corpus redistribution license is verified.
- License URL: https://www.usccb.org/committees/catechism/use-catechism-catholic-church

## 7. Provenance evidence
Configured source inventory requires manual verification and keeps import_allowed=false.

## 8. Source checksum
unknown

## 9. Normalized checksum
4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945

## 10. File count
- Files discovered: 0
- Files validated: 0
- Failed files: 0

## 11. Paragraph count
- Expected: 2865
- Found: 0

## 12. Paragraph coverage
- Minimum paragraph: unknown
- Maximum paragraph: unknown
- Missing paragraphs: 2865

## 13. Missing/duplicate/malformed records
- Missing: 2865
- Duplicate paragraph numbers: 0
- Malformed paragraph numbers: 0
- Empty paragraphs: 0

## 14. Structural coverage
- Parts: 0
- Sections: 0
- Chapters: 0
- Articles: 0
- Paragraphs with hierarchy: 0

## 15. Existing CCC compatibility
{
    "existing_catechism_documents": 7,
    "existing_source_names": [
        "Baltimore Catechism",
        "Catechism of the Catholic Church"
    ],
    "incoming_source_name": "Catechism of the Catholic Church",
    "same_source_reference_collisions": [],
    "cross_source_reference_collisions": [],
    "future_requirement": "Full CCC import should preserve source-qualified CCC resolution so legacy CCC records remain distinguishable."
}

## 16. Duplicate diagnostics
- Duplicate content groups: 0

## 17. Import-readiness decision
NO

## 18. Risks
- Full CCC text is copyrighted and may require written permission for corpus-scale use.
- Online availability does not prove redistribution rights.
- Community transcriptions require independent provenance and license verification.

## 19. Files changed
See sprint final report.

## 20. Tests
See sprint final report.

## 21. Exact next step
Obtain and document explicit full-corpus permission or another verified redistribution license before staging or importing CCC text.
