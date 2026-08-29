<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Knowledge\Importing\Services\CatechismCorpusAuditService;
use App\Application\Knowledge\Importing\Services\KnowledgeSourceRegistry;
use App\Application\Knowledge\Importing\Services\ProvenanceGate;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

final class KnowledgeCatechismAuditCommand extends Command
{
    protected $signature = 'knowledge:ccc-audit
                            {--path=* : Specific CCC source file or directory path to audit}
                            {--source-id=catechism.ccc : Source inventory identifier for provenance status}
                            {--format=table : Output format: table or json}
                            {--write-report : Write docs/ccc-source-acquisition-report.md}';

    protected $description = 'Audit Catechism source readiness without importing data.';

    public function handle(
        CatechismCorpusAuditService $audit,
        KnowledgeSourceRegistry $sources,
        ProvenanceGate $gate,
    ): int {
        $sourceId = (string) $this->option('source-id');
        $gateResult = $gate->evaluate($sources->resolve('catechism'), $sourceId === '' ? null : $sourceId);
        $result = $audit->audit($this->paths(), $gateResult);

        if ((bool) $this->option('write-report')) {
            File::ensureDirectoryExists(base_path('docs'));
            File::put(base_path('docs/ccc-source-acquisition-report.md'), $this->report($result));
        }

        if ($this->option('format') === 'json') {
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            return $result['import_ready'] === true ? self::SUCCESS : self::FAILURE;
        }

        $source = $result['source_identity'];
        $summary = $result['summary'];

        $this->line('CCC SOURCE READINESS');
        $this->line('Source: '.$this->display($source['source_name'] ?? null));
        $this->line('Edition: '.$this->display($source['edition'] ?? null));
        $this->line('Format: '.$this->display($result['files'][0]['format'] ?? null));
        $this->newLine();
        $this->line('Paragraphs:');
        $this->line('Expected: '.$summary['expected_maximum_paragraph_number']);
        $this->line('Found: '.$summary['unique_paragraph_count']);
        $this->line('Missing: '.$summary['missing_paragraph_numbers']);
        $this->line('Duplicate paragraph numbers: '.$summary['duplicate_paragraph_numbers']);
        $this->line('Malformed paragraph numbers: '.$summary['malformed_paragraph_numbers']);
        $this->line('Empty paragraphs: '.$summary['empty_paragraphs']);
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
            'storage/app/imports/staging/catechism/ccc/normalized',
            'storage/app/imports/staging/catechism/ccc/source',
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
        $coverage = $result['structural_coverage'];

        return implode("\n", [
            '# CCC Source Acquisition Report',
            '',
            'Generated: '.now()->toIso8601String(),
            '',
            '## 1. Executive decision',
            (string) $result['decision'],
            '',
            '## 2. Selected source',
            '- Name: '.$this->display($source['source_name'] ?? null),
            '- Edition: '.$this->display($source['edition'] ?? null),
            '- Language: '.$this->display($source['language'] ?? null),
            '',
            '## 3. Alternative candidates',
            '- Official USCCB/Vatican online text: authoritative, but full-corpus reuse requires manual permission verification.',
            '- Community JSON transcriptions: technically convenient, but provenance/licensing is not sufficient for production import.',
            '',
            '## 4. Repository/source URL',
            $this->display($source['source_url'] ?? null),
            '',
            '## 5. Exact version/commit',
            'Requires manual pin before import.',
            '',
            '## 6. License evidence',
            '- License: '.$this->display($source['license'] ?? null),
            '- License URL: '.$this->display($source['license_url'] ?? null),
            '',
            '## 7. Provenance evidence',
            'Configured source inventory requires manual verification and keeps import_allowed=false.',
            '',
            '## 8. Source checksum',
            $this->display($result['source_checksum']),
            '',
            '## 9. Normalized checksum',
            $this->display($result['normalized_checksum']),
            '',
            '## 10. File count',
            '- Files discovered: '.$summary['files_discovered'],
            '- Files validated: '.$summary['files_validated'],
            '- Failed files: '.$summary['failed_files'],
            '',
            '## 11. Paragraph count',
            '- Expected: '.$summary['expected_maximum_paragraph_number'],
            '- Found: '.$summary['unique_paragraph_count'],
            '',
            '## 12. Paragraph coverage',
            '- Minimum paragraph: '.$this->display($summary['minimum_paragraph_number']),
            '- Maximum paragraph: '.$this->display($summary['maximum_paragraph_number']),
            '- Missing paragraphs: '.$summary['missing_paragraph_numbers'],
            '',
            '## 13. Missing/duplicate/malformed records',
            '- Missing: '.$summary['missing_paragraph_numbers'],
            '- Duplicate paragraph numbers: '.$summary['duplicate_paragraph_numbers'],
            '- Malformed paragraph numbers: '.$summary['malformed_paragraph_numbers'],
            '- Empty paragraphs: '.$summary['empty_paragraphs'],
            '',
            '## 14. Structural coverage',
            '- Parts: '.$coverage['parts'],
            '- Sections: '.$coverage['sections'],
            '- Chapters: '.$coverage['chapters'],
            '- Articles: '.$coverage['articles'],
            '- Paragraphs with hierarchy: '.$coverage['paragraphs_with_hierarchy'],
            '',
            '## 15. Existing CCC compatibility',
            json_encode($result['existing_legacy_compatibility'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            '',
            '## 16. Duplicate diagnostics',
            '- Duplicate content groups: '.$summary['duplicate_content'],
            '',
            '## 17. Import-readiness decision',
            $result['import_ready'] === true ? 'YES' : 'NO',
            '',
            '## 18. Risks',
            '- Full CCC text is copyrighted and may require written permission for corpus-scale use.',
            '- Online availability does not prove redistribution rights.',
            '- Community transcriptions require independent provenance and license verification.',
            '',
            '## 19. Files changed',
            'See sprint final report.',
            '',
            '## 20. Tests',
            'See sprint final report.',
            '',
            '## 21. Exact next step',
            'Obtain and document explicit full-corpus permission or another verified redistribution license before staging or importing CCC text.',
            '',
        ]);
    }
}
