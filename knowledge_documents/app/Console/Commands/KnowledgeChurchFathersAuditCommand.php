<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Knowledge\Importing\Services\ChurchFathersCorpusAuditService;
use App\Application\Knowledge\Importing\Services\KnowledgeSourceRegistry;
use App\Application\Knowledge\Importing\Services\ProvenanceGate;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

final class KnowledgeChurchFathersAuditCommand extends Command
{
    protected $signature = 'knowledge:church-fathers-audit
                            {--path=* : Specific Church Fathers source file or directory path to audit}
                            {--source-id=church_fathers.public_domain_candidate : Source inventory identifier for provenance status}
                            {--format=table : Output format: table or json}
                            {--write-report : Write docs/church-fathers-source-acquisition-report.md}';

    protected $description = 'Audit Church Fathers source readiness without importing data.';

    public function handle(
        ChurchFathersCorpusAuditService $audit,
        KnowledgeSourceRegistry $sources,
        ProvenanceGate $gate,
    ): int {
        $sourceId = (string) $this->option('source-id');
        $gateResult = $gate->evaluate($sources->resolve('church_fathers'), $sourceId === '' ? null : $sourceId);
        $result = $audit->audit($this->paths(), $gateResult);

        if ((bool) $this->option('write-report')) {
            File::ensureDirectoryExists(base_path('docs'));
            File::put(base_path('docs/church-fathers-source-acquisition-report.md'), $this->report($result));
        }

        if ($this->option('format') === 'json') {
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            return $result['import_ready'] === true ? self::SUCCESS : self::FAILURE;
        }

        $summary = $result['summary'];
        $source = $result['source_identity'];

        $this->line('CHURCH FATHERS SOURCE READINESS');
        $this->line('Source: '.$this->display($source['source_name'] ?? null));
        $this->line('Edition: '.$this->display($source['edition'] ?? null));
        $this->line('Format: '.$this->display($result['files'][0]['format'] ?? null));
        $this->newLine();
        $this->line('Fathers:');
        $this->line('Expected: '.$summary['fathers_expected']);
        $this->line('Found: '.$summary['fathers_found']);
        $this->line('Priority missing: '.$summary['priority_fathers_missing']);
        $this->newLine();
        $this->line('Works found: '.$summary['works_found']);
        $this->line('Records found: '.$summary['records_found']);
        $this->line('Duplicate records: '.$summary['duplicate_records']);
        $this->line('Malformed records: '.$summary['malformed_records']);
        $this->line('Empty records: '.$summary['empty_records']);
        $this->line('Missing metadata: '.$summary['missing_metadata']);
        $this->line('Scripture references: '.$summary['scripture_references']);
        $this->newLine();
        $this->line('Provenance:');
        $this->line('Source URL: '.$this->display($source['source_url'] ?? null));
        $this->line('License: '.$this->display($source['license'] ?? null));
        $this->line('License URL: '.$this->display($source['license_url'] ?? null));
        $this->line('Copyright: '.$this->display($source['copyright_status'] ?? null));
        $this->line('Verification: '.$this->display($source['verification_status'] ?? null));
        $this->newLine();
        $this->line('Import readiness: '.($result['import_ready'] === true ? 'YES' : 'NO'));
        $this->line('Decision: '.$result['decision']);

        if ($result['blocking_reasons'] !== []) {
            $this->warn('Blocking reasons:');
            foreach ($result['blocking_reasons'] as $reason) {
                $this->warn('- '.$reason);
            }
        }

        return $result['import_ready'] === true ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<string>
     */
    private function paths(): array
    {
        $explicitPaths = array_values(array_filter(array_map(
            static fn (mixed $path): string => trim((string) $path),
            (array) $this->option('path'),
        ), static fn (string $path): bool => $path !== ''));

        if ($explicitPaths !== []) {
            return $this->expandPaths($explicitPaths);
        }

        return $this->expandPaths([
            'storage/app/imports/staging/church-fathers/normalized',
            'storage/app/imports/staging/church-fathers/source',
        ]);
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function expandPaths(array $paths): array
    {
        $files = new Collection();

        foreach ($paths as $path) {
            $resolved = $this->resolvePath($path);
            if (is_file($resolved)) {
                $files->push($resolved);

                continue;
            }

            if (! is_dir($resolved)) {
                continue;
            }

            $finder = new Finder();
            $finder->files()->in($resolved)->name('*.json')->sortByName();

            foreach ($finder as $file) {
                $realPath = $file->getRealPath();
                if ($realPath !== false) {
                    $files->push($realPath);
                }
            }
        }

        return $files->unique()->values()->all();
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/^[A-Z]:[\\\\\/]/i', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function display(mixed $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? 'unknown' : $value;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function report(array $result): string
    {
        $source = $result['source_identity'];
        $summary = $result['summary'];
        $legacy = json_encode($result['existing_legacy_compatibility'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return implode("\n", [
            '# Church Fathers Source Acquisition Report',
            '',
            'Generated: '.now()->toIso8601String(),
            '',
            '## 1. Executive decision',
            (string) $result['decision'],
            '',
            '## 2. Selected Fathers',
            'Initial priority: Clement of Rome, Ignatius of Antioch, Polycarp of Smyrna, Justin Martyr, Irenaeus of Lyons, Cyprian of Carthage, Athanasius, Basil the Great, Gregory Nazianzen, Cyril of Jerusalem, Ambrose, Jerome, Augustine, John Chrysostom, Leo the Great.',
            '',
            '## 3. Selected works',
            'Candidate sources are documented in docs/source-manifests/church-fathers-initial-public-domain-candidates.json. No corpus files are staged yet.',
            '',
            '## 4. Source candidates reviewed',
            '- Library of Congress / Internet Archive scans of Ante-Nicene Fathers and Nicene/Post-Nicene Fathers historical editions.',
            '- CCEL machine-readable editions as a possible convenience source, pending transcription-rights review.',
            '- New Advent and other web editions rejected for acquisition until independent underlying-edition and site-transcription rights are verified.',
            '',
            '## 5. Exact source/edition',
            $this->display($source['edition'] ?? null),
            '',
            '## 6. Translator/editor',
            'Roberts, Donaldson, Coxe, Schaff, Wace, and volume-specific historical translators/editors require per-volume capture before import.',
            '',
            '## 7. Copyright/public-domain evidence',
            $this->display($source['license'] ?? null),
            '',
            '## 8. Provenance status',
            '- Verification: '.$this->display($source['verification_status'] ?? null),
            '- Import allowed: '.($source['import_allowed'] === true ? 'true' : 'false'),
            '',
            '## 9. Corpus size',
            '- Files: '.$summary['files_discovered'],
            '- Fathers found: '.$summary['fathers_found'],
            '- Works found: '.$summary['works_found'],
            '- Records found: '.$summary['records_found'],
            '',
            '## 10. Structure',
            'Normalized records preserve father, father_id, work, work_id, section, title, text, source_reference, edition, translator, and metadata.',
            '',
            '## 11. Metadata',
            'Metadata supports volume, editor, publication_year, publisher, language, original_language, topics, scripture_references, catechism_references, church_father_references, cross_references, license, license_url, source_url, and acquisition_url.',
            '',
            '## 12. Scripture-reference handling',
            'Explicit scripture references are preserved as metadata only. No graph edges are generated in this sprint.',
            '',
            '## 13. Existing-data compatibility',
            $legacy,
            '',
            '## 14. Security considerations',
            'No production documents, embeddings, retrieval behavior, graph records, agents, or CCC status were modified.',
            '',
            '## 15. Tests',
            'See sprint final report.',
            '',
            '## 16. Static analysis',
            'See sprint final report.',
            '',
            '## 17. Docker verification',
            'See sprint final report.',
            '',
            '## 18. Files changed',
            'See sprint final report.',
            '',
            '## 19. Remaining risks',
            '- Exact files, checksums, and source-version pins are not recorded because no corpus source was acquired/staged.',
            '- Digital transcription rights must be verified separately from historical edition copyright status.',
            '- Existing importer currently supports only a subset of the 15 priority Fathers.',
            '',
            '## 20. Exact next step',
            'Manually select a specific public-domain historical edition scan/OCR set, record exact source URLs and checksums, then stage a small normalized sample under storage/app/imports/staging/church-fathers/ for audit.',
            '',
        ]);
    }
}
