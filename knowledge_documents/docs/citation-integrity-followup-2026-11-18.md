# Citation Integrity Follow-up — 2026-11-18

## Outcome

Reviewed the 46 orphan references listed in `data-stabilization-audit-2026-11-18.md` against the available staged CCC and Church Fathers source material and the local audit environment. Two CCC transcription errors were directly contradicted by the staged extraction and corrected in the normalized CCC source JSON. No other reference was changed because the evidence requires an edition/versification decision, reveals an extraction limitation, or conflicts with the available database snapshot.

No application code, configuration, provenance, or import authorization was changed. No database import or update was run. The corrected CCC JSON is under `storage/app`, which is intentionally ignored by Git; verify the file directly rather than expecting it in `git status`.

## Source-supported corrections

| Record | Previous value | Corrected value | Evidence |
|---|---|---|---|
| CCC 381 | `Eph 1:36` | `Eph 1:3-6` | Staged source extraction `storage/app/imports/staging/catechism/ccc/source/ccc-layout.txt`, paragraph 381, lines 2634-2636, has `cf. Eph 1:3-6`; `ccc-raw.txt` also has the correctly separated range. |
| CCC 1276 | `Mt 28:1920` | `Mt 28:19-20` | Staged extraction `storage/app/imports/staging/catechism/ccc/source/ccc-raw.txt`, lines 10301-10303, splits the citation across lines as `Mt 28:19-20`. |

Both replacements were exact, unique matches in `storage/app/imports/staging/catechism/ccc/normalized/catechism-ccc-extracted.json`. The JSON was parsed after writing; paragraphs 381 and 1276 contain the corrected text. Since both corrected citations are ranges and the graph resolver does not expand ranges, they may remain orphaned until resolver coverage is addressed.

## Other flagged references

- **33 same-chapter ranges:** source citations are retained; the existing resolver expects a single exact verse document and does not expand ranges. No source-data edit can resolve this behavior.
- **Six Psalm-number references:** leave unchanged. The source citations and possible candidate mappings do not establish one safe numbering policy for the indexed Douay-Rheims data. Approve a versification mapping policy before creating links.
- **2 Corinthians 13:14 and 1 Corinthians 13:27:** leave unchanged. These Church Fathers references require source-edition/numbering review; no corrected citation is established by the available evidence.
- **Song of Songs 1:6:** the CCEL XML for `npnf204` encodes the source as `Cant. i. 6` and gives OSIS `Song.1.6` (`npnf204.xml`, `v.iii.i-p29.2`). This points to a book-name or indexed-target mapping issue, but no data mapping was applied without confirmation against the Bible index and its canonical aliases.
- **1 John 1:8-2:** the CCEL source explicitly has `1 John i. 8–ii. 2` (`npnf206.xml`, line 37411). The source is intact; the extracted range loses the second chapter. Preserving this citation requires extraction/resolver work, which is outside this data-only step.
- **Isaiah 153:32:** no matching Isaiah citation is present in the normalized `npnf101` section identified by the audit. The current database snapshot could not be matched to the database used in Step 1, so the source/derived-metadata discrepancy remains unresolved.

The two CCC corrections change malformed source citations into valid ranges but do not establish that the 46 graph orphans have been cleared. The current database could not be safely reconciled with the corrected source in this environment.

## Verification and environment limits

After editing, `php artisan knowledge:ccc-audit --format=table` reported 2,865 paragraphs found, with zero missing, duplicate, malformed, or empty paragraphs. Its provenance decision remains blocked; provenance was not changed.

The available native Artisan database snapshot does not match the Step 1 Docker snapshot:

| Metric | Step 1 snapshot | Current native CLI snapshot |
|---|---:|---:|
| Graph nodes | 42,598 | 37,204 |
| Graph edges | 641 | 0 |
| CCC database documents | 2,865 | 5 |
| Church Fathers database documents | 2,590 | 3 |

Docker access failed because the Docker Desktop engine pipe was unavailable. The native `graph:verify` and `knowledge:status` commands were run read-only and reported the older snapshot above. They do not verify the Step 1 database or the effect of the corrections there. I did not run `knowledge:import`, since it would target this mismatched database and the CCC source remains provenance-blocked.

No tests were run; no application code changed. The next safe verification requires restoring access to the same database environment used for Step 1, then reviewing/importing only these corrected records under the existing provenance rules and rerunning the graph audit.
