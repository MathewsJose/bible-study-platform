# Church Fathers Corpus Import

Updated: 2026-11-18

## Result

- Imported the 15 priority authors into the local knowledge database.
- Normalized corpus: 2,588 records across 613 works; 0 duplicate, malformed, empty, or missing-metadata records in the pre-import audit.
- Database contains 2,590 Church Father documents: 2,588 normalized source records and two pre-existing Catena Aurea records. The 228 stale rows from the encoding repair were removed after approval; a database check found zero duplicate Church Father references.
- Import used `--no-embeddings`; embedding coverage remains 0%.
- The source inventory remains `requires_verification` and `import_allowed=false`. A development-only per-command override was used for this personal local import. Do not redistribute this corpus based on this import.
- An additional conservative encoding pass repaired reversible mojibake in 240 normalized files and synced 617 updated documents to the database. A marker scan still flags 225 of 797 normalized JSON files for manual review; fields that could not be converted losslessly were left unchanged.

## Coverage

| Author | Records |
| --- | ---: |
| Ambrose | 73 |
| Athanasius | 251 |
| Augustine | 454 |
| Basil the Great | 405 |
| Clement of Rome | 59 |
| Cyprian of Carthage | 106 |
| Cyril of Jerusalem | 24 |
| Gregory Nazianzen | 61 |
| Ignatius of Antioch | 124 |
| Irenaeus of Lyons | 228 |
| Jerome | 171 |
| John Chrysostom | 73 |
| Justin Martyr | 311 |
| Leo the Great | 212 |
| Polycarp of Smyrna | 36 |
| **Total** | **2,588** |

## Sources staged

CCEL XML files are stored under `storage/app/imports/staging/church-fathers/source/`; normalized JSON files are under the adjacent `normalized/` directory. XML checksums pin the acquired files:

| File | CCEL URL | SHA-256 |
| --- | --- | --- |
| `anf01.xml` | <https://www.ccel.org/ccel/s/schaff/anf01.xml> | `8012EA0E35B497D2FBD783F9D4FD7B3A27D98C6DC66FD427B50D7312E6DD45AF` |
| `anf05.xml` | <https://www.ccel.org/ccel/s/schaff/anf05.xml> | `A0623805B4C825198BF4542A4976C58F755808A531FB72B7CB481633EBB59744` |
| `npnf101.xml` | <https://www.ccel.org/ccel/s/schaff/npnf101.xml> | `5A251BA0E3EF934821F3998BA1E3AB52EA40DAE02CED15FBD36BB111FD81AFC0` |
| `npnf109.xml` | <https://www.ccel.org/ccel/s/schaff/npnf109.xml> | `6D0887393B4D197D7784CBEA989AEB422D7E38F55711B4C4D4AF85E3DE680175` |
| `npnf204.xml` | <https://www.ccel.org/ccel/s/schaff/npnf204.xml> | `BD625A0FA4F5DDD4B2FA13FCEE753DE8832EA4B316625E0E06454BEB81CFA652` |
| `npnf206.xml` | <https://www.ccel.org/ccel/s/schaff/npnf206.xml> | `6BF37AFFB240F5A775995AB2353C00569B34990130C98649A358F30F37F41F8D` |
| `npnf207.xml` | <https://www.ccel.org/ccel/s/schaff/npnf207.xml> | `3AC73F4179C0B7D6E66E6FEA04AE572E64C0E4A80E8FA38980B40366C8A13928` |
| `npnf208.xml` | <https://www.ccel.org/ccel/s/schaff/npnf208.xml> | `95CF3DAFEFCCEC80E0949A03C7F1F605DA293302D0DC7A8BD62A4E711A0C5532` |
| `npnf210.xml` | <https://www.ccel.org/ccel/s/schaff/npnf210.xml> | `C6F1A9D66653852D8B743C84A613C72C521DFB1B05602F0A2EFF400C17665EE8` |
| `npnf212.xml` | <https://www.ccel.org/ccel/s/schaff/npnf212.xml> | `F701B4CE5196BC5890E50ADABCE4900CD07B803F3221115A7CCE526AE0A95570` |

The XML volumes belong to the historical *Ante-Nicene Fathers* and *Nicene and Post-Nicene Fathers* collections; authors, editors, translators, and included works vary by volume. The normalized records retain source URLs and edition fields where available.

## Import notes and remaining work

- Long historical headings exceeded the database title limit in four Irenaeus files. The importer now bounds the display title to 255 characters and preserves the full heading in metadata; all 228 Irenaeus records were retried successfully.
- A conservative repair reversed detectable UTF-8/Windows-1252 mojibake in 3,256 fields across 686 normalized files. Some text fields still contain suspicious encoding markers and need manual review before treating the transcription as publication quality.
- The encoding repair changed some work names, so the importer created 228 new rows rather than replacing older rows. Each stale row had a newer row with the same source file and section reference. The older rows were removed after approval; a read-only database check confirmed 2,590 Church Father documents and zero duplicate references.
- Earlier failed attempts remain in import-manifest history (34 failed records across four old manifests); later retries stored the affected Irenaeus records successfully. The repair batch reported zero failures.
- Final normalized-corpus audit: 2,588 records, 613 works, all 15 priority authors, with zero duplicate, malformed, empty, or missing-metadata records. Import readiness remains blocked by the unverified provenance inventory.
- Existing validation does not establish transcription fidelity, completeness of each historical volume, or redistribution permission.
- CCEL's rights terms and the project's source inventory still require per-edition and digital-transcription review before any redistribution or broader publication. See [CCEL copyright information](https://www.ccel.org/about/copyright.html).
- Tests were not run.

## Follow-up data work (2026-11-18)

- Re-imported all 2,588 normalized records after adding extraction for explicit Bible citations using Arabic and Roman-numeral chapter/verse notation. The database reports 558 Scripture-reference entries and 558 cross-reference entries across the 2,590 Church Fathers documents.
- Rebuilt the graph after the CCC and Church Fathers imports and text repair. The graph has 641 relationships (529 `COMMENTS_ON`, 112 `SCRIPTURE_REFERENCE`), zero duplicate relationships, and zero broken references. The rebuild reported 46 unresolved/orphaned references.
- A marker scan still flags 225 of the 797 normalized JSON files for possible encoding damage. Manual review is still needed before treating those transcriptions as publication quality.
- Embedding coverage remains 0%. The local embedding service image build stalled during Docker image export and was stopped; no embedding generation was performed.
- The source inventory remains unverified and blocks approved import/redistribution. The refresh used a per-process development override for the user's personal-use corpus; the inventory configuration was not changed.
