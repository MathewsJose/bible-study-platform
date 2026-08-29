<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Importing\Services;

use App\Application\Knowledge\Importing\DTOs\ProvenanceGateResult;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;
use JsonException;

final readonly class CatechismCorpusAuditService
{
    private const ExpectedMinimumParagraph = 1;

    private const ExpectedMaximumParagraph = 2865;

    /**
     * @param  list<string>  $paths
     * @return array<string, mixed>
     */
    public function audit(array $paths, ProvenanceGateResult $provenance): array
    {
        $startedAt = microtime(true);
        $files = [];
        $records = [];
        $malformed = [];
        $empty = [];

        foreach ($paths as $path) {
            $file = $this->auditFile($path);
            $files[] = $file;
            $malformed = [...$malformed, ...$file['malformed_paragraph_numbers']];
            $empty = [...$empty, ...$file['empty_paragraphs']];
            $records = [...$records, ...$file['records']];
        }

        $numbers = array_values(array_filter(
            array_map(static fn (array $record): ?int => $record['paragraph_number'], $records),
            static fn (?int $number): bool => $number !== null,
        ));
        $uniqueNumbers = array_values(array_unique($numbers));
        sort($uniqueNumbers);

        $missing = array_values(array_diff(range(self::ExpectedMinimumParagraph, self::ExpectedMaximumParagraph), $uniqueNumbers));
        $duplicates = $this->duplicateParagraphs($records);
        $duplicateContent = $this->duplicateContent($records);
        $structuralCoverage = $this->structuralCoverage($records);
        $sourceChecksum = $this->sourceChecksum($files);
        $normalized = $this->normalizedRecords($records);
        $normalizedChecksum = hash('sha256', json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $legacy = $this->legacyCompatibility($records);
        $technicalComplete = $records !== []
            && $missing === []
            && $duplicates === []
            && $malformed === []
            && $empty === [];

        $blockingReasons = $this->blockingReasons(
            technicalComplete: $technicalComplete,
            files: $files,
            missing: $missing,
            duplicates: $duplicates,
            malformed: $malformed,
            empty: $empty,
            provenance: $provenance,
        );

        return [
            'decision' => $technicalComplete && $provenance->allowed ? 'PASS' : ($provenance->allowed ? 'CONDITIONAL GO' : 'BLOCKED - PROVENANCE'),
            'source_identity' => [
                'source_id' => $provenance->source?->id ?? 'catechism.ccc',
                'source_name' => $provenance->source?->name ?? 'Catechism of the Catholic Church',
                'document_type' => 'catechism',
                'edition' => $provenance->source?->edition,
                'language' => $provenance->source?->language ?? 'en',
                'source_url' => $provenance->source?->sourceUrl,
                'license' => $provenance->source?->license,
                'license_url' => $provenance->source?->licenseUrl,
                'copyright_status' => $provenance->source?->copyrightStatus->value,
                'verification_status' => $provenance->source?->verificationStatus->value,
                'import_allowed' => $provenance->source?->importAllowed ?? false,
            ],
            'provenance' => $provenance->toArray(),
            'summary' => [
                'files_discovered' => count($files),
                'files_validated' => count(array_filter($files, static fn (array $file): bool => $file['readable'] && $file['errors'] === [])),
                'failed_files' => count(array_filter($files, static fn (array $file): bool => $file['errors'] !== [])),
                'paragraph_count' => count($records),
                'unique_paragraph_count' => count($uniqueNumbers),
                'minimum_paragraph_number' => $uniqueNumbers[0] ?? null,
                'maximum_paragraph_number' => $uniqueNumbers === [] ? null : $uniqueNumbers[count($uniqueNumbers) - 1],
                'expected_minimum_paragraph_number' => self::ExpectedMinimumParagraph,
                'expected_maximum_paragraph_number' => self::ExpectedMaximumParagraph,
                'missing_paragraph_numbers' => count($missing),
                'duplicate_paragraph_numbers' => count($duplicates),
                'malformed_paragraph_numbers' => count(array_unique($malformed)),
                'empty_paragraphs' => count(array_unique($empty)),
                'duplicate_content' => count($duplicateContent),
                'technical_complete' => $technicalComplete,
                'import_ready' => $technicalComplete && $provenance->allowed,
                'elapsed_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ],
            'missing_paragraph_numbers' => $missing,
            'duplicate_paragraph_numbers' => $duplicates,
            'malformed_paragraph_numbers' => array_values(array_unique($malformed)),
            'empty_paragraphs' => array_values(array_unique($empty)),
            'duplicate_content' => $duplicateContent,
            'structural_coverage' => $structuralCoverage,
            'existing_legacy_compatibility' => $legacy,
            'source_checksum' => $sourceChecksum,
            'normalized_checksum' => $normalizedChecksum,
            'normalized_format' => [
                'record_shape' => ['source_id', 'source_name', 'paragraph_number', 'title', 'text', 'part', 'section', 'chapter', 'article', 'source_reference', 'metadata'],
                'records_preview' => array_slice($normalized, 0, 3),
            ],
            'files' => $this->withoutRecords($files),
            'blocking_reasons' => $blockingReasons,
            'import_ready' => $technicalComplete && $provenance->allowed,
        ];
    }

    /**
     * @return array{path: string, readable: bool, format: string|null, checksum: string|null, errors: list<string>, records: list<array<string, mixed>>, malformed_paragraph_numbers: list<string>, empty_paragraphs: list<string>}
     */
    private function auditFile(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            return [
                'path' => $path,
                'readable' => false,
                'format' => null,
                'checksum' => null,
                'errors' => ["Unable to read [{$path}]."],
                'records' => [],
                'malformed_paragraph_numbers' => [],
                'empty_paragraphs' => [],
            ];
        }

        try {
            $payload = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            return [
                'path' => $path,
                'readable' => true,
                'format' => 'invalid_json',
                'checksum' => hash('sha256', $contents),
                'errors' => [$exception->getMessage()],
                'records' => [],
                'malformed_paragraph_numbers' => [],
                'empty_paragraphs' => [],
            ];
        }

        if (! is_array($payload)) {
            return [
                'path' => $path,
                'readable' => true,
                'format' => 'unknown',
                'checksum' => hash('sha256', $contents),
                'errors' => ['CCC source must be a JSON object or list.'],
                'records' => [],
                'malformed_paragraph_numbers' => [],
                'empty_paragraphs' => [],
            ];
        }

        $format = $this->format($payload);
        $records = $this->records($payload, $path, hash('sha256', $contents));
        $malformed = [];
        $empty = [];

        foreach ($records as $index => $record) {
            if ($record['paragraph_number'] === null) {
                $malformed[] = basename($path).':index '.$index;
            }

            if (trim((string) $record['text']) === '') {
                $empty[] = $record['source_reference'] ?? basename($path).':index '.$index;
            }
        }

        return [
            'path' => $path,
            'readable' => true,
            'format' => $format,
            'checksum' => hash('sha256', $contents),
            'errors' => $records === [] ? ['No CCC paragraph records found.'] : [],
            'records' => $records,
            'malformed_paragraph_numbers' => $malformed,
            'empty_paragraphs' => $empty,
        ];
    }

    /**
     * @param  array<string, mixed>|list<mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function records(array $payload, string $path, string $sourceChecksum): array
    {
        $items = isset($payload['paragraphs']) && is_array($payload['paragraphs'])
            ? $payload['paragraphs']
            : $payload;
        $sourceName = (string) ($payload['catechism'] ?? $payload['source_name'] ?? 'Catechism of the Catholic Church');

        $records = [];
        foreach ((array) $items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $number = $this->paragraphNumber($item);
            $hierarchy = is_array($item['hierarchy'] ?? null) ? $item['hierarchy'] : [];

            $records[] = [
                'source_id' => (string) ($payload['source_id'] ?? 'catechism.ccc'),
                'source_name' => $sourceName,
                'paragraph_number' => $number,
                'title' => (string) ($item['title'] ?? $item['heading'] ?? ($number === null ? 'CCC paragraph' : "CCC {$number}")),
                'text' => trim((string) ($item['content'] ?? $item['text'] ?? '')),
                'part' => $this->stringOrNull($item['part'] ?? $hierarchy['part'] ?? null),
                'section' => $this->stringOrNull($item['section'] ?? $hierarchy['section'] ?? null),
                'chapter' => $this->stringOrNull($item['chapter'] ?? $hierarchy['chapter'] ?? null),
                'article' => $this->stringOrNull($item['article'] ?? $hierarchy['article'] ?? null),
                'source_reference' => $number === null ? basename($path).':'.$index : "CCC {$number}",
                'source_file' => $path,
                'source_checksum' => $sourceChecksum,
                'metadata' => [
                    'language' => $payload['language'] ?? 'en',
                    'source_edition' => $payload['source_edition'] ?? null,
                    'footnotes' => $item['footnotes'] ?? [],
                    'cross_references' => $item['ccc_references'] ?? $item['internal_references'] ?? [],
                    'scripture_references' => $item['scripture_references'] ?? [],
                ],
            ];
        }

        return $records;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function paragraphNumber(array $item): ?int
    {
        $value = $item['number'] ?? $item['paragraph_number'] ?? $item['id'] ?? null;

        if (is_int($value) && $value >= self::ExpectedMinimumParagraph && $value <= self::ExpectedMaximumParagraph) {
            return $value;
        }

        if (is_string($value) && preg_match('/^\d+$/', trim($value)) === 1) {
            $number = (int) $value;

            return $number >= self::ExpectedMinimumParagraph && $number <= self::ExpectedMaximumParagraph ? $number : null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|list<mixed>  $payload
     */
    private function format(array $payload): string
    {
        if (isset($payload['paragraphs'])) {
            return 'ccc_paragraphs_json';
        }

        if (array_is_list($payload)) {
            return 'ccc_list_json';
        }

        return 'unknown_json';
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array{paragraph_number: int, occurrences: int, files: list<string>}>
     */
    private function duplicateParagraphs(array $records): array
    {
        $grouped = [];
        foreach ($records as $record) {
            if ($record['paragraph_number'] === null) {
                continue;
            }

            $grouped[(int) $record['paragraph_number']][] = (string) $record['source_file'];
        }

        $duplicates = [];
        foreach ($grouped as $number => $files) {
            if (count($files) > 1) {
                $duplicates[] = [
                    'paragraph_number' => (int) $number,
                    'occurrences' => count($files),
                    'files' => array_values(array_unique($files)),
                ];
            }
        }

        return $duplicates;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array{checksum: string, occurrences: int, paragraph_numbers: list<int>}>
     */
    private function duplicateContent(array $records): array
    {
        $grouped = [];
        foreach ($records as $record) {
            $text = trim((string) $record['text']);
            if ($text === '') {
                continue;
            }

            $grouped[hash('sha256', mb_strtolower($text))][] = (int) ($record['paragraph_number'] ?? 0);
        }

        $duplicates = [];
        foreach ($grouped as $checksum => $numbers) {
            if (count($numbers) > 1) {
                $duplicates[] = [
                    'checksum' => $checksum,
                    'occurrences' => count($numbers),
                    'paragraph_numbers' => array_values(array_filter($numbers)),
                ];
            }
        }

        return $duplicates;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return array<string, mixed>
     */
    private function structuralCoverage(array $records): array
    {
        return [
            'parts' => $this->uniqueCount($records, 'part'),
            'sections' => $this->uniqueCount($records, 'section'),
            'chapters' => $this->uniqueCount($records, 'chapter'),
            'articles' => $this->uniqueCount($records, 'article'),
            'paragraphs_with_hierarchy' => count(array_filter(
                $records,
                static fn (array $record): bool => ($record['part'] ?? null) !== null
                    || ($record['section'] ?? null) !== null
                    || ($record['chapter'] ?? null) !== null
                    || ($record['article'] ?? null) !== null,
            )),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function uniqueCount(array $records, string $key): int
    {
        return count(array_unique(array_filter(array_map(
            static fn (array $record): string => trim((string) ($record[$key] ?? '')),
            $records,
        ), static fn (string $value): bool => $value !== '')));
    }

    /**
     * @param  list<array<string, mixed>>  $files
     */
    private function sourceChecksum(array $files): ?string
    {
        $hashes = array_values(array_filter(array_map(
            static fn (array $file): ?string => $file['checksum'],
            $files,
        )));

        if ($hashes === []) {
            return null;
        }

        sort($hashes);

        return hash('sha256', implode("\n", $hashes));
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array<string, mixed>>
     */
    private function normalizedRecords(array $records): array
    {
        usort($records, static fn (array $first, array $second): int => [
            $first['paragraph_number'] ?? PHP_INT_MAX,
            $first['source_reference'] ?? '',
        ] <=> [
            $second['paragraph_number'] ?? PHP_INT_MAX,
            $second['source_reference'] ?? '',
        ]);

        return array_map(static fn (array $record): array => [
            'source_id' => $record['source_id'],
            'source_name' => $record['source_name'],
            'paragraph_number' => $record['paragraph_number'],
            'title' => $record['title'],
            'text' => preg_replace('/\s+/', ' ', (string) $record['text']),
            'part' => $record['part'],
            'section' => $record['section'],
            'chapter' => $record['chapter'],
            'article' => $record['article'],
            'source_reference' => $record['source_reference'],
            'metadata' => $record['metadata'],
        ], $records);
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return array<string, mixed>
     */
    private function legacyCompatibility(array $records): array
    {
        $sourceName = 'Catechism of the Catholic Church';
        $existing = KnowledgeDocumentRecord::query()
            ->where('source_type', 'catechism')
            ->get(['source_name', 'reference', 'metadata']);
        $incomingReferences = array_values(array_filter(array_map(
            static fn (array $record): ?string => $record['paragraph_number'] === null ? null : 'CCC '.$record['paragraph_number'],
            $records,
        )));
        $collisions = $existing
            ->filter(static fn (KnowledgeDocumentRecord $document): bool => in_array($document->reference, $incomingReferences, true))
            ->map(static fn (KnowledgeDocumentRecord $document): array => [
                'source_name' => $document->source_name,
                'reference' => $document->reference,
            ])
            ->values()
            ->all();

        return [
            'existing_catechism_documents' => $existing->count(),
            'existing_source_names' => $existing->pluck('source_name')->unique()->values()->all(),
            'incoming_source_name' => $sourceName,
            'same_source_reference_collisions' => array_values(array_filter(
                $collisions,
                static fn (array $row): bool => $row['source_name'] === $sourceName,
            )),
            'cross_source_reference_collisions' => array_values(array_filter(
                $collisions,
                static fn (array $row): bool => $row['source_name'] !== $sourceName,
            )),
            'future_requirement' => 'Full CCC import should preserve source-qualified CCC resolution so legacy CCC records remain distinguishable.',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $files
     * @param  list<int>  $missing
     * @param  list<array<string, mixed>>  $duplicates
     * @param  list<string>  $malformed
     * @param  list<string>  $empty
     * @return list<string>
     */
    private function blockingReasons(
        bool $technicalComplete,
        array $files,
        array $missing,
        array $duplicates,
        array $malformed,
        array $empty,
        ProvenanceGateResult $provenance,
    ): array {
        $reasons = [];

        if ($files === []) {
            $reasons[] = 'No staged CCC source files were found.';
        }

        if (! $technicalComplete) {
            $reasons[] = 'Technical CCC completeness validation has not passed.';
        }

        if ($missing !== []) {
            $reasons[] = 'Missing CCC paragraph numbers: '.implode(', ', array_slice($missing, 0, 20));
        }

        if ($duplicates !== []) {
            $reasons[] = 'Duplicate CCC paragraph numbers detected.';
        }

        if ($malformed !== []) {
            $reasons[] = 'Malformed CCC paragraph numbers detected.';
        }

        if ($empty !== []) {
            $reasons[] = 'Empty CCC paragraphs detected.';
        }

        foreach ($provenance->errors as $error) {
            $reasons[] = $error;
        }

        foreach ($provenance->warnings as $warning) {
            $reasons[] = $warning;
        }

        return array_values(array_unique($reasons));
    }

    private function stringOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  list<array<string, mixed>>  $files
     * @return list<array<string, mixed>>
     */
    private function withoutRecords(array $files): array
    {
        return array_map(static function (array $file): array {
            unset($file['records']);

            return $file;
        }, $files);
    }
}
