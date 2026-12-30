<?php

namespace App\Application\History\Services;

use App\Application\Bible\Services\ScriptureReferenceBuilder;
use App\Application\History\DTOs\HistoricalContextDTO;
use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Application\Knowledge\Enums\KnowledgeInterest;
use App\Application\Knowledge\Services\KnowledgeSourceSelectionPolicy;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use Illuminate\Support\Arr;

class HistoryService
{
    public function __construct(
        private readonly KnowledgeServiceClientInterface $knowledge,
        private readonly ScriptureReferenceBuilder $references,
        private readonly KnowledgeSourceSelectionPolicy $sourceSelection
    ) {}

    public function getHistoricalContext(
        string $language,
        string $version,
        string $book,
        int $chapter,
        ?int $verse = null,
        bool $ragSupplement = false
    ): HistoricalContextDTO {
        $normalizedBook = $this->references->normalizedBook($book);
        if ($normalizedBook === 'john' && $chapter >= 1 && $chapter <= 21) {
            $records = match ($chapter) {
                1 => John1HistoricalContextCatalog::records(),
                2 => John2HistoricalContextCatalog::records(),
                3 => John3HistoricalContextCatalog::records(),
                4 => John4HistoricalContextCatalog::records(),
                5 => John5HistoricalContextCatalog::records(),
                default => John6to21HistoricalContextCatalog::records($chapter),
            };
            $localContext = $this->localContext($normalizedBook, $chapter, $verse, $records);

            return $ragSupplement
                ? $this->supplementLocalContext($localContext, $language, $version, $book, $chapter, $verse)
                : $localContext;
        }

        $payload = $this->buildPayload($this->retrieveDocuments($language, $version, $book, $chapter, $verse));

        return new HistoricalContextDTO(
            book: $normalizedBook,
            chapter: $chapter,
            verse: $verse,
            history: $payload['history'],
            items: $payload['items'],
            itemSources: array_map(static fn (array $reference): array => [$reference], $payload['history']['references'])
        );
    }

    private function localContext(string $book, int $chapter, ?int $verse, array $records): HistoricalContextDTO
    {
        $chapterIndexes = $verse === null ? range(0, 9) : [0, 1];
        if ($verse !== null) {
            $chapterIndexes = [...$chapterIndexes, ...match ($chapter) {
                1 => match ($verse) {
                    1, 14 => [4],
                    28 => [5, 6],
                    44 => [7],
                    46 => [8],
                    25, 26, 27, 29, 30, 31, 32, 33, 34 => [9],
                    default => [],
                },
                2 => match ($verse) {
                    1 => [1],
                    6, 7 => [3, 4],
                    11 => [5],
                    13, 14, 15, 16 => [6, 7],
                    19, 20, 21, 22 => [8],
                    default => [],
                },
                3 => match ($verse) {
                    3 => [3],
                    5 => [4],
                    8 => [5],
                    14 => [6],
                    22, 23 => [8],
                    default => [],
                },
                4 => match ($verse) {
                    4 => [1],
                    6 => [2, 5],
                    9 => [3],
                    20 => [3, 4],
                    23, 24 => [8],
                    39, 42 => [9],
                    default => [],
                },
                5 => match ($verse) {
                    2 => [1, 2, 3],
                    5, 6 => [4],
                    8, 9 => [5],
                    17 => [6],
                    31, 32, 39 => [7, 8],
                    default => [],
                },
                default => [],
            }];
        }

        $selected = array_values(array_filter(
            $records,
            static fn (array $record): bool => $record['verse'] === $verse && $verse !== null
                || ($record['verse'] === null && in_array($record['chapter_index'], $chapterIndexes, true))
        ));
        $items = array_map(static fn (array $record): string => $record['content'], $selected);
        $itemSources = array_map(static fn (array $record): array => $record['sources'], $selected);
        $references = [];
        foreach ($itemSources as $sources) {
            foreach ($sources as $source) {
                $references[] = $source;
            }
        }
        $requested = $this->sourceSelection->sourceTypesFor(KnowledgeInterest::History);
        $summary = $items[0] ?? null;

        return new HistoricalContextDTO(
            book: $book,
            chapter: $chapter,
            verse: $verse,
            history: [
                'summary' => $summary,
                'details' => null,
                'references' => $references,
                'availability' => [
                    'status' => $items === [] ? 'unavailable' : 'available',
                    'requested' => $requested,
                    'available' => ['historical_context'],
                    'unavailable' => [],
                    'not_requested' => [],
                    'failed' => [],
                ],
            ],
            items: $items,
            itemSources: $itemSources
        );
    }

    private function supplementLocalContext(
        HistoricalContextDTO $local,
        string $language,
        string $version,
        string $book,
        int $chapter,
        ?int $verse
    ): HistoricalContextDTO {
        try {
            $documents = $this->retrieveDocuments($language, $version, $book, $chapter, $verse);
        } catch (KnowledgeServiceException) {
            return $local;
        }

        if ($documents === []) {
            return $local;
        }

        $items = $local->items;
        $itemSources = $local->itemSources;
        $references = $local->history['references'] ?? [];
        $itemIndexes = [];
        foreach ($items as $index => $item) {
            $itemIndexes[strtolower(trim((string) $item))] = $index;
        }

        foreach ($documents as $document) {
            $content = trim((string) ($document['content'] ?? ''));
            if ($content === '') {
                continue;
            }

            $source = [
                'reference' => (string) ($document['reference'] ?? ''),
                'source_name' => (string) ($document['source_name'] ?? ''),
                'source_type' => (string) ($document['source_type'] ?? ''),
                'title' => (string) ($document['title'] ?? ''),
                'content' => $content,
                'metadata' => is_array($document['metadata'] ?? null) ? $document['metadata'] : [],
            ];
            if ($source['reference'] !== '') {
                $references[] = $source;
            }

            $key = strtolower($content);
            if (array_key_exists($key, $itemIndexes)) {
                $index = $itemIndexes[$key];
                $itemSources[$index] = array_values(array_merge($itemSources[$index] ?? [], [$source]));
                continue;
            }

            $itemIndexes[$key] = count($items);
            $items[] = $content;
            $itemSources[] = [$source];
        }

        $history = $local->history;
        $history['references'] = $references;
        $history['availability']['available'] = array_values(array_unique(array_merge(
            $history['availability']['available'] ?? [],
            array_filter(array_map(static fn (array $document): string => (string) ($document['source_type'] ?? ''), $documents))
        )));

        return new HistoricalContextDTO(
            book: $local->book,
            chapter: $local->chapter,
            verse: $local->verse,
            history: $history,
            items: $items,
            itemSources: $itemSources
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function retrieveDocuments(string $language, string $version, string $book, int $chapter, ?int $verse = null): array
    {
        try {
            $verseText = $verse === null ? null : $this->resolveVerseText($book, $chapter, $verse, $version);
            $result = $this->knowledge->retrieve($this->retrievalPayload($language, $book, $chapter, $verse, $verseText));
        } catch (KnowledgeServiceException $exception) {
            if ($exception->statusCode === 404) {
                return [];
            }

            throw $exception;
        }

        $sourceTypes = $this->sourceSelection->sourceTypesFor(KnowledgeInterest::History);

        return array_values(array_filter(
            (array) Arr::get($result->data, 'context', []),
            static fn (mixed $document): bool => is_array($document)
                && in_array((string) ($document['source_type'] ?? ''), $sourceTypes, true)
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function retrievalPayload(string $language, string $book, int $chapter, ?int $verse = null, ?string $verseText = null): array
    {
        $reference = $verse === null
            ? $this->references->chapterReference($book, $chapter)
            : $this->references->verseReference($book, $chapter, $verse);

        return [
            'query' => trim($reference.' '.($verseText ?? '').' historical context commentary'),
            'filters' => [
                // Retrieve the selected Bible verse as a graph seed; discard it from
                // the panel response after the Knowledge Service expands references.
                'source_types' => [
                    ...$this->sourceSelection->sourceTypesFor(KnowledgeInterest::History),
                    'bible_verse',
                ],
                'book' => $this->references->canonicalBook($book),
                'chapter' => $chapter,
                'language' => $language,
                'tradition' => 'catholic',
            ],
            'top_k' => 5,
            'context_limit' => 5,
        ];
    }

    private function resolveVerseText(string $book, int $chapter, int $verse, string $version): ?string
    {
        $reference = $this->references->verseReference($book, $chapter, $verse);

        try {
            $result = $this->knowledge->resolveReference($reference, [
                'source_type' => 'bible_verse',
                'translation' => $this->translation($version),
            ]);
        } catch (KnowledgeServiceException $exception) {
            if ($exception->statusCode === 404) {
                return null;
            }

            throw $exception;
        }

        $document = (array) Arr::get($result->data, 'document', []);
        $text = trim((string) ($document['content'] ?? ''));

        return $text === '' ? null : $text;
    }

    private function translation(string $version): string
    {
        return match (strtolower(str_replace('-', '_', $version))) {
            'drb', 'douay', 'douay_rheims' => 'douay_rheims',
            default => strtolower(str_replace('-', '_', $version)),
        };
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @return array{history: array<string, mixed>, items: array<int, string>}
     */
    public function buildPayload(array $documents): array
    {
        $first = $documents[0] ?? [];
        $available = array_values(array_unique(array_filter(array_map(
            static fn (array $document): string => (string) ($document['source_type'] ?? ''),
            $documents
        ))));
        $requested = $this->sourceSelection->sourceTypesFor(KnowledgeInterest::History);

        return [
            'history' => [
                'summary' => $first === [] ? null : (string) ($first['content'] ?? ''),
                'details' => $first === [] ? null : (string) ($first['title'] ?? ''),
                'references' => array_values(array_filter(array_map(
                    static fn (array $document): array => [
                        'reference' => (string) ($document['reference'] ?? ''),
                        'source_name' => (string) ($document['source_name'] ?? ''),
                        'source_type' => (string) ($document['source_type'] ?? ''),
                        'title' => (string) ($document['title'] ?? ''),
                        'content' => (string) ($document['content'] ?? ''),
                        'metadata' => is_array($document['metadata'] ?? null) ? $document['metadata'] : [],
                    ],
                    $documents
                ), static fn (array $reference): bool => $reference['reference'] !== '')),
                'availability' => [
                    'status' => $documents === [] ? 'unavailable' : 'available',
                    'requested' => $requested,
                    'available' => $available,
                    'unavailable' => array_values(array_diff($requested, $available)),
                    'not_requested' => [],
                    'failed' => [],
                ],
            ],
            'items' => array_values(array_filter(array_map(
                static fn (array $document): string => (string) Arr::get(
                    $document,
                    'metadata.context_summary',
                    $document['content'] ?? ''
                ),
                $documents
            ))),
        ];
    }

    /**
     * @return array{summary: null, details: null, references: array<int, mixed>, availability: array<string, mixed>}
     */
    public function notRequestedPayload(): array
    {
        return [
            'summary' => null,
            'details' => null,
            'references' => [],
            'availability' => [
                'status' => 'not_requested',
                'requested' => [],
                'available' => [],
                'unavailable' => [],
                'not_requested' => $this->sourceSelection->sourceTypesFor(KnowledgeInterest::History),
                'failed' => [],
            ],
        ];
    }
}
