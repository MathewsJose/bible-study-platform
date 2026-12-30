<?php

declare(strict_types=1);

namespace App\Infrastructure\Knowledge\Importing;

use App\Application\Knowledge\Importing\DTOs\NormalizedKnowledgeDocument;
use App\Application\Knowledge\Importing\DTOs\RawKnowledgeDocument;
use App\Application\Knowledge\Importing\DTOs\ValidationResult;
use App\Domain\Knowledge\Enums\SourceType;
use App\Domain\Knowledge\Enums\Tradition;

final class WikipediaContextKnowledgeImporter extends AbstractFileKnowledgeImporter
{
    public function identifier(): string
    {
        return 'wikipedia_context';
    }

    public function displayName(): string
    {
        return 'Wikipedia Bible Context';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    /**
     * @return array{license: string, license_url: string, rights_notes: string}
     */
    public function licensing(): array
    {
        return [
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
            'rights_notes' => 'Wikipedia text is attributed per record by article URL and title. Preserve CC BY-SA 4.0 attribution when redistributing adapted text. No images are imported.',
        ];
    }

    public function supports(string $path): bool
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'json'
            && basename($path) === 'wikipedia-john-context.json';
    }

    public function validate(RawKnowledgeDocument $rawDocument): ValidationResult
    {
        try {
            $payload = $rawDocument->jsonPayload();
        } catch (\JsonException $exception) {
            return ValidationResult::invalid(['Wikipedia context JSON is invalid: '.$exception->getMessage()]);
        }

        $records = $payload['records'] ?? null;
        if (! is_array($records) || $records === []) {
            return ValidationResult::invalid(['Wikipedia context payload must contain a non-empty records array.']);
        }

        $errors = [];
        $identifiers = [];
        $references = [];

        foreach ($records as $index => $record) {
            if (! is_array($record)) {
                $errors[] = "Malformed Wikipedia context record at index {$index}.";
                continue;
            }

            $identifier = trim((string) ($record['id'] ?? ''));
            $category = (string) ($record['category'] ?? '');
            $chapter = (int) ($record['chapter'] ?? 0);
            $reference = trim((string) ($record['reference'] ?? ''));

            if ($identifier === '') {
                $errors[] = "Missing record id at index {$index}.";
            } elseif (isset($identifiers[$identifier])) {
                $errors[] = "Duplicate Wikipedia context record id [{$identifier}].";
            }
            $identifiers[$identifier] = true;

            if (! in_array($category, ['historical', 'geographical'], true)) {
                $errors[] = "Invalid context category [{$category}] at index {$index}.";
            }

            if (strtolower((string) ($record['book'] ?? '')) !== 'john' || $chapter < 1 || $chapter > 21) {
                $errors[] = "Wikipedia context record [{$identifier}] must target a valid John chapter.";
            }

            if ($reference === '') {
                $errors[] = "Missing Scripture reference for Wikipedia context record [{$identifier}].";
            } elseif (isset($references[$reference])) {
                $errors[] = "Duplicate Wikipedia context reference [{$reference}].";
            }
            $references[$reference] = true;

            if (trim((string) ($record['title'] ?? '')) === '' || trim((string) ($record['summary'] ?? '')) === '') {
                $errors[] = "Wikipedia context record [{$identifier}] requires a title and summary.";
            }

            if (trim((string) ($record['source_article_title'] ?? '')) === '' || ! filter_var($record['source_url'] ?? null, FILTER_VALIDATE_URL)) {
                $errors[] = "Wikipedia context record [{$identifier}] requires an article title and source URL.";
            }

            if (trim((string) ($record['source_excerpt'] ?? '')) === '') {
                $errors[] = "Wikipedia context record [{$identifier}] requires supporting source text.";
            }

            if (trim((string) ($record['retrieved_at'] ?? '')) === '') {
                $errors[] = "Wikipedia context record [{$identifier}] requires a retrieval date.";
            }
        }

        return $errors === [] ? ValidationResult::valid() : ValidationResult::invalid(array_values(array_unique($errors)));
    }

    /**
     * @return list<NormalizedKnowledgeDocument>
     */
    public function normalize(RawKnowledgeDocument $rawDocument): array
    {
        $payload = $rawDocument->jsonPayload();
        $documents = [];

        foreach ($payload['records'] as $record) {
            $category = (string) $record['category'];
            $chapter = (int) $record['chapter'];
            $passageReference = (string) $record['reference'];
            $sourceExcerpt = trim((string) $record['source_excerpt']);
            $summary = trim((string) $record['summary']);
            $reference = "{$passageReference} [{$category}]";
            $content = $summary."\n\nSource text from Wikipedia: “{$sourceExcerpt}”";
            $checksum = hash('sha256', $reference.'|'.$content);

            $documents[] = new NormalizedKnowledgeDocument(
                sourceType: SourceType::Article->value,
                sourceName: 'Wikipedia',
                tradition: Tradition::Catholic->value,
                reference: $reference,
                title: (string) $record['title'],
                content: $content,
                language: $this->language($rawDocument),
                checksum: $checksum,
                metadata: $this->provenance($rawDocument, [
                    'book' => 'John',
                    'chapter' => $chapter,
                    'context_category' => $category,
                    'context_id' => (string) $record['id'],
                    'passage_reference' => $passageReference,
                    'source_article_title' => (string) $record['source_article_title'],
                    'source_url' => (string) $record['source_url'],
                    'source_revision' => $record['source_revision'] ?? null,
                    'source_excerpt' => $sourceExcerpt,
                    'context_summary' => $summary,
                    'retrieved_at' => (string) $record['retrieved_at'],
                    'license' => 'CC BY-SA 4.0',
                    'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                    'attribution' => 'Wikipedia contributors; see the linked article history.',
                ]),
            );
        }

        return $documents;
    }
}
