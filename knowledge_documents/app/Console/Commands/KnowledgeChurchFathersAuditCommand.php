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
                            {--write-report : Write docs/retrieval-sprint-38-report.md}';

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
            File::put(base_path('docs/retrieval-sprint-38-report.md'), $this->report($result));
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
        $discovery = $result['source_discovery'];

        return implode("\n", [
            '# Sprint 38 - Church Fathers Corpus Acquisition',
            '',
            'Generated: '.now()->toIso8601String(),
            '',
            '## 1. Executive Decision',
            (string) $result['decision'],
            '',
            '## 2. CCC Freeze Confirmation',
            'CCC acquisition and implementation are intentionally paused pending copyright permission.',
            '',
            '## 3. Church Fathers Scope',
            'Initial priority: Clement of Rome, Ignatius of Antioch, Polycarp of Smyrna, Justin Martyr, Irenaeus of Lyons, Cyprian of Carthage, Athanasius, Basil the Great, Gregory Nazianzen, Cyril of Jerusalem, Ambrose, Jerome, Augustine, John Chrysostom, Leo the Great.',
            '',
            '## 4. Sources Investigated',
            $this->markdownSources((array) ($discovery['candidate_sources'] ?? [])),
            '',
            '## 5. Selected Sources',
            $this->markdownSources((array) ($discovery['selected_sources'] ?? [])),
            '',
            '## 6. Rejected Sources',
            $this->markdownRejectedSources((array) ($discovery['rejected_or_deferred_sources'] ?? [])),
            '',
            '## 7. Provenance Evidence',
            $this->markdownList((array) ($discovery['verification_notes'] ?? [])),
            '',
            '## 8. Licensing Status',
            $this->display($source['license'] ?? null),
            '',
            '## 9. Acquisition Status',
            '- Files discovered: '.$summary['files_discovered'],
            '- Files validated: '.$summary['files_validated'],
            '- Failed files: '.$summary['failed_files'],
            '',
            '## 10. Corpus Structure',
            '- Fathers expected: '.$summary['fathers_expected'],
            '- Fathers found: '.$summary['fathers_found'],
            '- Works found: '.$summary['works_found'],
            '- Records found: '.$summary['records_found'],
            '',
            '## 11. Normalization',
            'Normalized records preserve father, father_id, work, work_id, section, title, text, source_reference, edition, translator, and metadata. No graph edges are generated in this sprint.',
            '',
            '## 12. Checksums',
            '- Source checksum: '.$this->display($result['source_checksum'] ?? null),
            '- Normalized checksum: '.$this->display($result['normalized_checksum'] ?? null),
            '',
            '## 13. Existing-Data Compatibility',
            '```json',
            $legacy,
            '```',
            '',
            '## 14. Import Readiness',
            '- Verification: '.$this->display($source['verification_status'] ?? null),
            '- Import allowed: '.($source['import_allowed'] === true ? 'true' : 'false'),
            '- Technical complete: '.($summary['technical_complete'] === true ? 'true' : 'false'),
            '- Import ready: '.($summary['import_ready'] === true ? 'true' : 'false'),
            '',
            '## 15. Production Safety',
            'No production documents, embeddings, retrieval behavior, graph records, agents, MCP, security policy, Core API contract, or CCC provenance status were modified.',
            '',
            '## 16. Tests',
            'See sprint final response.',
            '',
            '## 17. PHPStan',
            'See sprint final response.',
            '',
            '## 18. Pint',
            'See sprint final response.',
            '',
            '## 19. Diff Check',
            'See sprint final response.',
            '',
            '## 20. Docker Verification',
            'See sprint final response.',
            '',
            '## 21. Remaining Risks',
            '- Exact files, checksums, and source-version pins are not recorded because no corpus source was acquired/staged.',
            '- Digital transcription rights must be verified separately from historical edition copyright status.',
            '- Existing importer currently supports only a subset of the 15 priority Fathers.',
            '',
            '## 22. Exact Next Step',
            'Manually provide or approve one exact Church Fathers digital source package, including source URLs, edition, translator/editor, license/copyright evidence, and checksums. Then stage a small normalized sample under storage/app/imports/staging/church-fathers/ and rerun php artisan knowledge:church-fathers-audit --write-report.',
            '',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $sources
     */
    private function markdownSources(array $sources): string
    {
        if ($sources === []) {
            return 'No source is approved or selected for import.';
        }

        $lines = ['| Source | Status | License | Import Allowed | Notes |', '| --- | --- | --- | --- | --- |'];
        foreach ($sources as $source) {
            $name = (string) ($source['series'] ?? $source['source'] ?? $source['name'] ?? 'unknown');
            $status = (string) ($source['candidate_status'] ?? $source['status'] ?? 'requires_verification');
            $license = (string) ($source['license'] ?? 'unknown');
            $allowed = ($source['import_allowed'] ?? false) === true ? 'true' : 'false';
            $notes = (string) ($source['reason'] ?? $source['provenance_notes'] ?? $source['edition'] ?? '');

            $lines[] = '| '.$name.' | '.$status.' | '.$license.' | '.$allowed.' | '.$notes.' |';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<array<string, mixed>>  $sources
     */
    private function markdownRejectedSources(array $sources): string
    {
        if ($sources === []) {
            return 'No rejected or deferred sources recorded.';
        }

        $lines = [];
        foreach ($sources as $source) {
            $lines[] = '- '.$this->display($source['source'] ?? null).': '.$this->display($source['reason'] ?? null);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<mixed>  $items
     */
    private function markdownList(array $items): string
    {
        if ($items === []) {
            return 'No provenance evidence is recorded.';
        }

        return implode("\n", array_map(
            fn (mixed $item): string => '- '.$this->display($item),
            $items,
        ));
    }
}
