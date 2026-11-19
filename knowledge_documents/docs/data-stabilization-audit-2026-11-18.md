# Data Stabilization Audit — 2026-11-18

## Scope and result

This pass was a read-only audit of the current knowledge corpus, graph links, CCC reference extraction, and reversible Church Fathers encoding candidates. No application code, database rows, source files, embeddings, or provenance records were changed. No tests were run.

## Current corpus baseline

| Area | Audit result |
|---|---:|
| Bible | 73 books; 35,809 verses; no duplicate or validation failures |
| Catechism of the Catholic Church (CCC) | 2,865 paragraphs across 5 parts, 12 sections, and 12 articles; 129 Scripture references; 0 internal CCC references; embeddings 0% |
| Church Fathers | 2,590 documents; 16 authors; 617 works; 558 Scripture references and 558 cross-references; 34 historical failed-manifest validation failures; embeddings 0% |
| Knowledge graph | 42,598 nodes; 641 edges (529 `COMMENTS_ON`, 112 `SCRIPTURE_REFERENCE`); no duplicate or broken graph links |
| Church Fathers duplicate audit | 0 within-source duplicates; 0 cross-source duplicates |

The CCC audit found every one of its 2,865 paragraphs present, with no duplicate, malformed, or empty paragraphs. Its import remains blocked by the recorded provenance state (`permission_required`, `requires_verification`, `import_allowed=false`). This audit did not alter that state.

## CCC internal references

The normalized CCC JSON records contain `number`, `title`, `content`, and `hierarchy`; they have no supplied internal-reference arrays. A scan of the 34 extracted text files found zero `CCC <number>`-style references. The normalized paragraph content scan also found zero such references. There were no malformed or ambiguous CCC-style references to count in the available extraction.

This is evidence that the current extraction does not carry explicit CCC-to-CCC references. It does not establish that the published CCC has no such references. Recovering footnotes, marginal references, or equivalent source metadata is needed before those links can be populated safely.

## Unresolved graph references

The graph audit found 46 orphaned references across 42,598 scanned documents:

| Finding | Count | Interpretation |
|---|---:|---|
| Valid same-chapter verse ranges | 33 | The resolver seeks one exact verse document and does not expand ranges. These are resolver coverage gaps, not evidence of bad source data. |
| Alternate Psalm numbering | 6 | Candidate verses exist under a different Psalm numbering. Each needs an explicit versification mapping review. |
| Verse exceeds indexed chapter | 4 | Source wording, transcription, or edition versification needs review. |
| Reversed/truncated range | 1 | Likely extraction or formatting issue; inspect source before repairing. |
| Reference has no matching indexed verse | 1 | Verify book mapping and verse extraction against the source. |
| Chapter absent from indexed Bible | 1 | Database extraction and normalized source disagree; inspect derived metadata and source. |

Full orphan inventory:

| Source | Reference | Finding |
|---|---|---|
| CCC 65 | Hebrews 1:1-2 | Valid range; resolver does not expand ranges |
| CCC 322 | Matthew 6:26-34 | Valid range; resolver does not expand ranges |
| CCC 322 | Psalms 55:23 | Alternate Psalm numbering; candidate Psalms 54:23 |
| CCC 381 | Ephesians 1:36 | Verse exceeds indexed chapter; review source wording/edition |
| CCC 592 | Matthew 5:17-19 | Valid range; resolver does not expand ranges |
| CCC 594 | John 5:16-18 | Valid range; resolver does not expand ranges |
| CCC 745 | Psalms 2:6-7 | Valid range; resolver does not expand ranges |
| CCC 866 | Ephesians 4:3-5 | Valid range; resolver does not expand ranges |
| CCC 1017 | 1 Corinthians 15:42-44 | Valid range; resolver does not expand ranges |
| CCC 1276 | Matthew 28:192 | Verse exceeds indexed chapter; review source wording/edition |
| CCC 1315 | Acts 8:14-17 | Valid range; resolver does not expand ranges |
| CCC 1526 | James 5:14-15 | Valid range; resolver does not expand ranges |
| CCC 2075 | Matthew 19:16-17 | Valid range; resolver does not expand ranges |
| CCC 2079 | James 2:10-11 | Valid range; resolver does not expand ranges |
| CCC 2463 | Luke 17:19-31 | Valid range; resolver does not expand ranges |
| CCC 2667 | Philippians 2:6-11 | Valid range; resolver does not expand ranges |
| npnf101 vii.1 vii.1.LV | Isaiah 153:32 | Chapter absent from indexed Bible; source and DB extraction disagree |
| npnf109 iii.xiii | Matthew 12:46-49 | Valid range; resolver does not expand ranges |
| npnf204 v.ii v.ii.iv | 2 Corinthians 13:14 | Verse exceeds indexed chapter; review source wording/edition |
| npnf204 v.iii v.iii.i | Song of Songs 1:6 | No exact indexed verse; review book/verse mapping |
| npnf204 v.iv v.iv.iii | Romans 8:19-21 | Valid range; resolver does not expand ranges |
| npnf204 v.iv v.iv.iv | Psalms 60:11 | Alternate Psalm numbering |
| npnf204 v.iv v.iv.vi | John 6:62-64 | Valid range; resolver does not expand ranges |
| npnf204 xv.ii | Psalms 22:22 | Alternate Psalm numbering |
| npnf206 v.CXX | John 20:1-18 | Valid range; resolver does not expand ranges |
| npnf206 v.CXX | John 20:1-8 | Valid range; resolver does not expand ranges |
| npnf206 v.CXX | Romans 9:14-29 | Valid range; resolver does not expand ranges |
| npnf206 v.LXXIV | 1 Kings 3:16-28 | Valid range; resolver does not expand ranges |
| npnf206 vi.ix vi.ix.II | Job 4:17-21 | Valid range; resolver does not expand ranges |
| npnf206 vi.ix vi.ix.II | 1 Corinthians 1:1-3 | Valid range; resolver does not expand ranges |
| npnf206 vi.ix vi.ix.II | 1 Corinthians 3:6-10 | Valid range; resolver does not expand ranges |
| npnf206 vi.ix vi.ix.II | 2 Corinthians 3:4-6 | Valid range; resolver does not expand ranges |
| npnf206 vi.ix vi.ix.II | Titus 3:4-7 | Valid range; resolver does not expand ranges |
| npnf206 vi.ix vi.ix.II | Psalms 116:11 | Alternate Psalm numbering; mapping is nontrivial |
| npnf206 vi.ix vi.ix.II | Matthew 10:22-34 | Valid range; resolver does not expand ranges |
| npnf206 vi.ix vi.ix.II | Lamentations 3:26-42 | Valid range; resolver does not expand ranges |
| npnf206 vi.v | Matthew 1:18-25 | Valid range; resolver does not expand ranges |
| npnf206 vi.vi vi.vi.II | 1 John 1:8-2 | Reversed/truncated extracted range; source citation is 1 John i. 8–ii. 2 |
| npnf208 vi.ii vi.ii.x | 1 Corinthians 13:27 | Verse exceeds indexed chapter; review source wording/edition |
| npnf210 iii.vi | Hebrews 6:4-6 | Valid range; resolver does not expand ranges |
| npnf210 iii.vi | Matthew 12:31-32 | Valid range; resolver does not expand ranges |
| npnf210 iii.vi | Genesis 1:1-26 | Valid range; resolver does not expand ranges |
| npnf210 iv.vi iv.vi.i | Hebrews 6:4-6 | Valid range; resolver does not expand ranges |
| npnf212 ii.iv ii.iv.xv | Psalms 44:22 | Alternate Psalm numbering |
| npnf207 ii.xxv | 1 John 2:20-28 | Valid range; resolver does not expand ranges |
| CCC 141 | Psalms 119:105 | Alternate Psalm numbering |

Notes on specific review cases:

- CCC 381 currently contains `Eph 1:36`, which is not a valid verse in the indexed chapter.
- CCC 1276 contains `(Mt 28:1920)` in the extracted content; the orphan reference `Matthew 28:192` appears to reflect a punctuation/digit extraction problem, but no corrected citation is assumed here.
- The normalized Church Father source text for `npnf101 vii.1.LV` has no Isaiah citation or `153` text, while the DB-derived extractor reports `Isaiah 153:32`. Treat this as a source/derived-metadata mismatch.
- The source text for `npnf204 v.ii.iv` explicitly cites `2 Cor. xiii. 14`; the indexed Douay-Rheims verse inventory has no such verse. Confirm the edition/versification before mapping.
- The source text for `npnf208 vi.ii.x` explicitly cites `1 Cor. xiii. 27`, an impossible verse number in chapter 13. Verify against the source edition before correction.
- The source text for `npnf204 v.iii.i` explicitly cites `Cant. i. 6`; confirm book/versification mapping before marking it resolved.
- The source text for `npnf206 vi.vi.II` explicitly cites `1 John i. 8–ii. 2`; the extracted reference `1 John 1:8-2` loses the second chapter and verse.

## Church Fathers encoding review

A read-only scan covered 797 normalized JSON source files:

- 225 files were flagged for encoding markers.
- 413 fields contained markers.
- 392 fields could not be represented as a whole in Windows-1252.
- 0 whole-field, fully lossless repair candidates remained.

No text was changed. The flagged files require manual review; earlier repair work is outside this audit pass.

## Decisions needed before the next data pass

1. Review and approve any source-backed corrections for the four invalid/out-of-range citations and the truncated 1 John range; keep the Isaiah DB/source mismatch on hold until its origin is identified.
2. Decide whether to scope a later code change to expand same-chapter ranges and preserve cross-chapter ranges in graph resolution. The current step authorized data review only.
3. Approve an explicit Psalm versification mapping policy before linking the six alternate-number references.
4. Keep CCC provenance/import authorization unchanged until the source and permission evidence is resolved by the owner.
5. Decide whether to obtain a CCC source extraction that preserves internal cross-reference metadata.

## Audit commands and limitations

The baseline was collected using the project's existing `knowledge:status`, `graph:verify`, `knowledge:duplicates --source-type=church_fathers`, and `knowledge:ccc-audit --format=table` commands. Orphan checks used the existing graph resolvers over the current indexed documents. This was a read-only data audit; no test suite was run. The CCC internal-reference count describes only markers present in the currently extracted files and normalized content.
