<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Importing\Services;

use App\Application\Knowledge\Importing\DTOs\ProvenanceGateResult;
use App\Infrastructure\Knowledge\Importing\ChurchFathersKnowledgeImporter;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;
use Illuminate\Support\Facades\File;
use JsonException;

final readonly class ChurchFathersCorpusAuditService
{
    /** @var list<string> */
    private const PriorityFathers = [
        'clement_of_rome',
        'ignatius_of_antioch',
        'polycarp_of_smyrna',
        'justin_martyr',
        'irenaeus_of_lyons',
        'cyprian_of_carthage',
        'athanasius',
        'basil_the_great',
        'gregory_nazianzen',
        'cyril_of_jerusalem',
        'ambrose',
        'jerome',
        'augustine',
        'john_chrysostom',
        'leo_the_great',
    ];

    public function __construct(private ChurchFathersKnowledgeImporter $importer) {}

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
        $missingMetadata = [];

        foreach ($paths as $path) {
            $file = $this->auditFile($path);
            $files[] = $file;
            $records = [...$records, ...$file['records']];
            $malformed = [...$malformed, ...$file['malformed_records']];
            $empty = [...$empty, ...$file['empty_records']];
            $missingMetadata = [...$missingMetadata, ...$file['missing_metadata']];
        }

        $fathersFound = $this->uniqueValues($records, 'father_id');
        $worksFound = $this->uniqueWorkKeys($records);
        $duplicateRecords = $this->duplicateRecords($records);
        $duplicateContent = $this->duplicateContent($records);
        $sourceChecksum = $this->sourceChecksum($files);
        $normalized = $this->normalizedRecords($records);
        $normalizedChecksum = hash('sha256', json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $legacy = $this->legacyCompatibility($records);
        $manifest = $this->sourceManifest();
        $technicalComplete = $records !== []
            && $malformed === []
            && $empty === []
            && $missingMetadata === []
            && $duplicateRecords === [];

        $importReady = $technicalComplete && $provenance->allowed;
        $blockingReasons = $this->blockingReasons(
            files: $files,
            technicalComplete: $technicalComplete,
            malformed: $malformed,
            empty: $empty,
            missingMetadata: $missingMetadata,
            duplicateRecords: $duplicateRecords,
            provenance: $provenance,
        );

        return [
            'decision' => $importReady ? 'PASS' : ($provenance->allowed ? 'BLOCKED - SOURCE' : 'BLOCKED - PROVENANCE'),
            'source_identity' => [
                'source_id' => $provenance->source?->id ?? 'church_fathers.public_domain_candidate',
                'source_name' => $provenance->source?->name ?? 'Church Fathers Candidate Source',
                'document_type' => 'church_fathers',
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
            'source_discovery' => [
                'manifest_path' => 'docs/source-manifests/church-fathers-initial-public-domain-candidates.json',
                'candidate_sources' => $manifest['candidate_sources'] ?? [],
                'selected_sources' => $manifest['selected_sources'] ?? [],
                'rejected_or_deferred_sources' => $manifest['rejected_or_deferred_sources'] ?? [],
                'verification_notes' => $manifest['verification_notes'] ?? [],
            ],
            'summary' => [
                'fathers_expected' => count(self::PriorityFathers),
                'fathers_found' => count($fathersFound),
                'priority_fathers_missing' => count(array_diff(self::PriorityFathers, $fathersFound)),
                'works_found' => count($worksFound),
                'records_found' => count($records),
                'malformed_records' => count(array_unique($malformed)),
                'empty_records' => count(array_unique($empty)),
                'missing_metadata' => count(array_unique($missingMetadata)),
                'duplicate_records' => count($duplicateRecords),
                'duplicate_content' => count($duplicateContent),
                'scripture_references' => $this->metadataReferenceCount($records, 'scripture_references'),
                'catechism_references' => $this->metadataReferenceCount($records, 'catechism_references'),
                'church_father_references' => $this->metadataReferenceCount($records, 'church_father_references'),
                'files_discovered' => count($files),
                'files_validated' => count(array_filter($files, static fn (array $file): bool => $file['readable'] && $file['errors'] === [])),
                'failed_files' => count(array_filter($files, static fn (array $file): bool => $file['errors'] !== [])),
                'technical_complete' => $technicalComplete,
                'import_ready' => $importReady,
                'elapsed_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ],
            'priority_fathers' => [
                'expected' => self::PriorityFathers,
                'found' => $fathersFound,
                'missing' => array_values(array_diff(self::PriorityFathers, $fathersFound)),
            ],
            'works_found' => $worksFound,
            'malformed_records' => array_values(array_unique($malformed)),
            'empty_records' => array_values(array_unique($empty)),
            'missing_metadata' => array_values(array_unique($missingMetadata)),
            'duplicate_records' => $duplicateRecords,
            'duplicate_content' => $duplicateContent,
            'normalized_format' => [
                'record_shape' => ['source_id', 'source_name', 'father', 'father_id', 'work', 'work_id', 'section', 'title', 'text', 'source_reference', 'edition', 'translator', 'metadata'],
                'records_preview' => array_slice($normalized, 0, 3),
            ],
            'source_checksum' => $sourceChecksum,
            'normalized_checksum' => $normalizedChecksum,
            'existing_legacy_compatibility' => $legacy,
            'files' => $this->withoutRecords($files),
            'blocking_reasons' => $blockingReasons,
            'import_ready' => $importReady,
        ];
    }

    /**
     * @return array{path: string, readable: bool, format: string|null, checksum: string|null, errors: list<string>, records: list<array<string, mixed>>, malformed_records: list<string>, empty_records: list<string>, missing_metadata: list<string>}
     */
    private function auditFile(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            return $this->failedFile($path, null, null, ["Unable to read [{$path}]."]);
        }

        $checksum = hash('sha256', $contents);

        try {
            $payload = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            return $this->failedFile($path, 'invalid_json', $checksum, [$exception->getMessage()]);
        }

        if (! is_array($payload)) {
            return $this->failedFile($path, 'unknown', $checksum, ['Church Fathers source must be a JSON object.']);
        }

        $raw = $this->importer->fetch($path);
        $validation = $this->importer->validate($raw);
        $records = $this->records($payload, $path, $checksum);
        $malformed = [];
        $empty = [];
        $missingMetadata = [];

        foreach ($records as $index => $record) {
            $reference = trim((string) $record['source_reference']);
            if ($reference === '') {
                $malformed[] = basename($path).':index '.$index;
            }

            if (trim((string) $record['text']) === '') {
                $empty[] = $reference === '' ? basename($path).':index '.$index : $reference;
            }

            foreach (['father', 'work', 'source_reference'] as $key) {
                if (trim((string) ($record[$key] ?? '')) === '') {
                    $missingMetadata[] = ($reference === '' ? basename($path).':index '.$index : $reference)." missing {$key}";
                }
            }
        }

        return [
            'path' => $path,
            'readable' => true,
            'format' => 'church_fathers_sections_json',
            'checksum' => $checksum,
            'errors' => $validation->valid ? [] : $validation->errors,
            'records' => $records,
            'malformed_records' => $malformed,
            'empty_records' => $empty,
            'missing_metadata' => $missingMetadata,
        ];
    }

    /**
     * @param  list<string>  $errors
     * @return array{path: string, readable: bool, format: string|null, checksum: string|null, errors: list<string>, records: list<array<string, mixed>>, malformed_records: list<string>, empty_records: list<string>, missing_metadata: list<string>}
     */
    private function failedFile(string $path, ?string $format, ?string $checksum, array $errors): array
    {
        return [
            'path' => $path,
            'readable' => $checksum !== null,
            'format' => $format,
            'checksum' => $checksum,
            'errors' => $errors,
            'records' => [],
            'malformed_records' => [],
            'empty_records' => [],
            'missing_metadata' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function records(array $payload, string $path, string $sourceChecksum): array
    {
        $author = trim((string) ($payload['author'] ?? ''));
        $work = trim((string) ($payload['work'] ?? ''));
        $sourceName = trim((string) ($payload['source_name'] ?? ($author !== '' && $work !== '' ? "{$author}, {$work}" : '')));
        $sourceId = trim((string) ($payload['source_id'] ?? 'church_fathers.public_domain_candidate'));
        $records = [];

        foreach ((array) ($payload['sections'] ?? []) as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $reference = trim((string) ($section['reference'] ?? ''));
            $content = trim((string) ($section['content'] ?? $section['text'] ?? ''));

            $records[] = [
                'source_id' => $sourceId,
                'source_name' => $sourceName,
                'father' => $author,
                'father_id' => $this->slug($author),
                'work' => $work,
                'work_id' => $this->slug($work),
                'section' => $this->stringOrNull($section['section'] ?? $section['chapter'] ?? $section['homily'] ?? $section['letter'] ?? null),
                'title' => trim((string) ($section['title'] ?? $reference)),
                'text' => $content,
                'source_reference' => $reference,
                'edition' => $this->stringOrNull($section['source_edition'] ?? $payload['source_edition'] ?? $payload['edition'] ?? null),
                'translator' => $this->stringOrNull($section['translator'] ?? $payload['translator'] ?? $payload['translation'] ?? null),
                'source_file' => $path,
                'source_checksum' => $sourceChecksum,
                'metadata' => [
                    'volume' => $section['volume'] ?? $payload['volume'] ?? null,
                    'editor' => $section['editor'] ?? $payload['editor'] ?? null,
                    'publication_year' => $section['publication_year'] ?? $payload['publication_year'] ?? null,
                    'publisher' => $section['publisher'] ?? $payload['publisher'] ?? null,
                    'language' => $section['language'] ?? $payload['language'] ?? 'en',
                    'original_language' => $section['original_language'] ?? $payload['original_language'] ?? null,
                    'topics' => array_values((array) ($section['topics'] ?? $payload['topics'] ?? [])),
                    'scripture_references' => $this->references($section, 'scripture_references'),
                    'catechism_references' => $this->references($section, 'catechism_references'),
                    'church_father_references' => $this->references($section, 'church_father_references'),
                    'cross_references' => $this->references($section, 'cross_references'),
                    'license' => $section['license'] ?? $payload['license'] ?? null,
                    'license_url' => $section['license_url'] ?? $payload['license_url'] ?? null,
                    'source_url' => $section['source_url'] ?? $payload['source_url'] ?? null,
                    'acquisition_url' => $section['acquisition_url'] ?? $payload['acquisition_url'] ?? null,
                ],
            ];
        }

        return $records;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<string>
     */
    private function uniqueValues(array $records, string $key): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (array $record): string => trim((string) ($record[$key] ?? '')),
            $records,
        ), static fn (string $value): bool => $value !== '')));
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<string>
     */
    private function uniqueWorkKeys(array $records): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (array $record): string => trim((string) ($record['father_id'] ?? '')).'::'.trim((string) ($record['work_id'] ?? '')),
            $records,
        ), static fn (string $value): bool => $value !== '::')));
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array{identity: string, occurrences: int, references: list<string>}>
     */
    private function duplicateRecords(array $records): array
    {
        $grouped = [];

        foreach ($records as $record) {
            $identity = implode('|', [
                trim((string) $record['father_id']),
                trim((string) $record['work_id']),
                trim((string) $record['source_reference']),
            ]);

            if ($identity === '||') {
                continue;
            }

            $grouped[$identity][] = trim((string) $record['source_reference']);
        }

        $duplicates = [];
        foreach ($grouped as $identity => $references) {
            if (count($references) > 1) {
                $duplicates[] = [
                    'identity' => $identity,
                    'occurrences' => count($references),
                    'references' => array_values(array_unique($references)),
                ];
            }
        }

        return $duplicates;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array{checksum: string, occurrences: int, references: list<string>}>
     */
    private function duplicateContent(array $records): array
    {
        $grouped = [];

        foreach ($records as $record) {
            $text = trim((string) $record['text']);
            if ($text === '') {
                continue;
            }

            $grouped[hash('sha256', mb_strtolower($text))][] = trim((string) $record['source_reference']);
        }

        $duplicates = [];
        foreach ($grouped as $checksum => $references) {
            if (count($references) > 1) {
                $duplicates[] = [
                    'checksum' => $checksum,
                    'occurrences' => count($references),
                    'references' => array_values(array_unique($references)),
                ];
            }
        }

        return $duplicates;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array<string, mixed>>
     */
    private function normalizedRecords(array $records): array
    {
        usort($records, static fn (array $first, array $second): int => [
            $first['father_id'] ?? '',
            $first['work_id'] ?? '',
            $first['source_reference'] ?? '',
        ] <=> [
            $second['father_id'] ?? '',
            $second['work_id'] ?? '',
            $second['source_reference'] ?? '',
        ]);

        return array_map(static fn (array $record): array => [
            'source_id' => $record['source_id'],
            'source_name' => $record['source_name'],
            'father' => $record['father'],
            'father_id' => $record['father_id'],
            'work' => $record['work'],
            'work_id' => $record['work_id'],
            'section' => $record['section'],
            'title' => $record['title'],
            'text' => preg_replace('/\s+/', ' ', (string) $record['text']),
            'source_reference' => $record['source_reference'],
            'edition' => $record['edition'],
            'translator' => $record['translator'],
            'metadata' => $record['metadata'],
        ], $records);
    }

    /**
     * @param  list<array<string, mixed>>  $files
     */
    private function sourceChecksum(array $files): ?string
    {
        $hashes = array_values(array_filter(array_map(
            static fn (array $file): ?string => is_string($file['checksum'] ?? null) ? $file['checksum'] : null,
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
     * @return array<string, mixed>
     */
    private function legacyCompatibility(array $records): array
    {
        $existing = KnowledgeDocumentRecord::query()
            ->where('source_type', 'church_father')
            ->get(['source_name', 'reference', 'metadata']);
        $incomingReferences = $this->uniqueValues($records, 'source_reference');
        $collisions = $existing
            ->filter(static fn (KnowledgeDocumentRecord $document): bool => in_array($document->reference, $incomingReferences, true))
            ->map(static fn (KnowledgeDocumentRecord $document): array => [
                'source_name' => $document->source_name,
                'reference' => $document->reference,
                'author' => is_array($document->metadata) ? ($document->metadata['author'] ?? null) : null,
                'work' => is_array($document->metadata) ? ($document->metadata['work'] ?? null) : null,
            ])
            ->values()
            ->all();

        return [
            'existing_church_father_documents' => $existing->count(),
            'existing_source_names' => $existing->pluck('source_name')->unique()->values()->all(),
            'reference_collisions' => $collisions,
            'future_requirement' => 'Full Church Fathers import should preserve father/work/section/source identity so legacy patristic records remain distinguishable.',
        ];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return list<string>
     */
    private function references(array $section, string $key): array
    {
        return array_values(array_filter(array_map(
            static fn (mixed $reference): string => trim((string) $reference),
            (array) ($section[$key] ?? []),
        ), static fn (string $reference): bool => $reference !== ''));
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function metadataReferenceCount(array $records, string $key): int
    {
        return array_sum(array_map(
            static fn (array $record): int => count((array) ($record['metadata'][$key] ?? [])),
            $records,
        ));
    }

    /**
     * @param  list<array<string, mixed>>  $files
     * @param  list<string>  $malformed
     * @param  list<string>  $empty
     * @param  list<string>  $missingMetadata
     * @param  list<array<string, mixed>>  $duplicateRecords
     * @return list<string>
     */
    private function blockingReasons(
        array $files,
        bool $technicalComplete,
        array $malformed,
        array $empty,
        array $missingMetadata,
        array $duplicateRecords,
        ProvenanceGateResult $provenance,
    ): array {
        $reasons = [];

        if ($files === []) {
            $reasons[] = 'No staged Church Fathers source files were found.';
        }

        if (! $technicalComplete) {
            $reasons[] = 'Technical Church Fathers validation has not passed.';
        }

        if ($malformed !== []) {
            $reasons[] = 'Malformed Church Fathers records detected.';
        }

        if ($empty !== []) {
            $reasons[] = 'Empty Church Fathers records detected.';
        }

        if ($missingMetadata !== []) {
            $reasons[] = 'Required Church Fathers metadata is missing.';
        }

        if ($duplicateRecords !== []) {
            $reasons[] = 'Duplicate Church Fathers father/work/reference identities detected.';
        }

        foreach ($provenance->errors as $error) {
            $reasons[] = $error;
        }

        foreach ($provenance->warnings as $warning) {
            $reasons[] = $warning;
        }

        return array_values(array_unique($reasons));
    }

    private function slug(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/^st\.?\s+/u', '', $value) ?? $value;
        $value = preg_replace('/^saint\s+/u', '', $value) ?? $value;
        $value = preg_replace('/[^a-z0-9]+/u', '_', $value) ?? $value;

        return trim($value, '_');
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

    /**
     * @return array<string, mixed>
     */
    private function sourceManifest(): array
    {
        $path = base_path('docs/source-manifests/church-fathers-initial-public-domain-candidates.json');

        if (! File::exists($path)) {
            return [];
        }

        try {
            $manifest = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($manifest) ? $manifest : [];
    }
}
