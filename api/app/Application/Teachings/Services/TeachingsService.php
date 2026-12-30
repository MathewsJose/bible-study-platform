<?php

namespace App\Application\Teachings\Services;

use App\Application\Bible\Services\ScriptureReferenceBuilder;
use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Application\Knowledge\Enums\KnowledgeInterest;
use App\Application\Knowledge\Services\KnowledgeSourceSelectionPolicy;
use App\Application\Teachings\DTOs\ChurchTeachingDTO;
use App\Domain\Teachings\Repositories\ChurchTeachingRepositoryInterface;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use Illuminate\Support\Arr;

class TeachingsService
{
    public function __construct(
        private readonly KnowledgeServiceClientInterface $knowledge,
        private readonly ScriptureReferenceBuilder $references,
        private readonly KnowledgeSourceSelectionPolicy $sourceSelection,
        private readonly ChurchTeachingRepositoryInterface $teachings
    ) {}

    public function getTeachings(
        string $language,
        string $version,
        string $book,
        int $chapter,
        ?int $verse = null,
        bool $ragSupplement = false
    ): ChurchTeachingDTO {
        $normalizedBook = $this->references->normalizedBook($book);

        if ($normalizedBook === 'john' && $chapter >= 1 && $chapter <= 21) {
            // Local catalogs are the fast, reliable source for these bundled
            // chapters. Avoid a database connection attempt before returning them.
            $records = match ($chapter) {
                1 => John1CatholicTeachingCatalog::records($language, 'drb'),
                2 => John2CatholicTeachingCatalog::records($language, 'drb'),
                3 => John3CatholicTeachingCatalog::records($language, 'drb'),
                4 => John4CatholicTeachingCatalog::records($language, 'drb'),
                5 => John5CatholicTeachingCatalog::records($language, 'drb'),
                default => John6to21CatholicTeachingCatalog::records($chapter, $language, 'drb'),
            };
            $records = array_values(array_filter(
                $records,
                static fn (array $teaching): bool => $verse === null
                    ? true
                    : in_array((int) $teaching['verse'], [0, $verse], true)
            ));

            if ($records !== []) {
                $items = array_map(
                    static fn (array $teaching): string => (string) ($teaching['summary'] ?? $teaching['details'] ?? ''),
                    $records
                );
                $itemSources = array_map(
                    static fn (array $teaching): array => array_values(array_filter(
                        (array) ($teaching['references'] ?? []),
                        static fn (mixed $reference): bool => is_array($reference)
                    )),
                    $records
                );
                $referencesForResponse = array_merge(...$itemSources);
                $first = $records[0];

                $localTeachings = new ChurchTeachingDTO(
                    book: $normalizedBook,
                    chapter: $chapter,
                    verse: $verse,
                    teachings: [
                        'summary' => $first['summary'] ?? null,
                        'details' => $first['details'] ?? null,
                        'tradition' => $first['tradition'] ?? 'Catholic',
                        'references' => $referencesForResponse,
                        'availability' => [
                            'status' => 'available',
                            'requested' => ['catholic_teaching'],
                            'available' => ['catholic_teaching'],
                            'unavailable' => [],
                            'not_requested' => [],
                            'failed' => [],
                        ],
                    ],
                    items: array_values(array_filter($items, static fn (string $item): bool => trim($item) !== '')),
                    itemSources: $itemSources
                );

                return $ragSupplement
                    ? $this->supplementLocalTeachings($localTeachings, $language, $version, $book, $chapter, $verse)
                    : $localTeachings;
            }
        }

        $payload = $this->buildPayload($this->retrieveDocuments($language, $version, $book, $chapter, $verse));

        return new ChurchTeachingDTO(
            book: $normalizedBook,
            chapter: $chapter,
            verse: $verse,
            teachings: $payload['teachings'],
            items: $payload['items'],
            itemSources: array_map(static fn (array $reference): array => [$reference], $payload['teachings']['references'])
        );
    }

    private function supplementLocalTeachings(
        ChurchTeachingDTO $local,
        string $language,
        string $version,
        string $book,
        int $chapter,
        ?int $verse
    ): ChurchTeachingDTO {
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
        $references = $local->teachings['references'] ?? [];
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

        $teachings = $local->teachings;
        $teachings['references'] = $references;
        $teachings['availability']['available'] = array_values(array_unique(array_merge(
            $teachings['availability']['available'] ?? [],
            array_filter(array_map(static fn (array $document): string => (string) ($document['source_type'] ?? ''), $documents))
        )));

        return new ChurchTeachingDTO(
            book: $local->book,
            chapter: $local->chapter,
            verse: $local->verse,
            teachings: $teachings,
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

        $sourceTypes = $this->sourceSelection->sourceTypesFor(KnowledgeInterest::Teachings);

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
            'query' => trim($reference.' '.($verseText ?? '').' Catholic teaching doctrine'),
            'filters' => [
                // Retrieve the selected Bible verse as a graph seed; discard it from
                // the panel response after the Knowledge Service expands references.
                'source_types' => [
                    ...$this->sourceSelection->sourceTypesFor(KnowledgeInterest::Teachings),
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
     * @return array{teachings: array<string, mixed>, items: array<int, string>}
     */
    public function buildPayload(array $documents): array
    {
        $first = $documents[0] ?? [];
        $available = array_values(array_unique(array_filter(array_map(
            static fn (array $document): string => (string) ($document['source_type'] ?? ''),
            $documents
        ))));
        $requested = $this->sourceSelection->sourceTypesFor(KnowledgeInterest::Teachings);

        return [
            'teachings' => [
                'summary' => $first === [] ? null : (string) ($first['content'] ?? ''),
                'details' => $first === [] ? null : (string) ($first['title'] ?? ''),
                'tradition' => 'Catholic',
                'references' => array_values(array_filter(array_map(
                    static fn (array $document): array => [
                        'reference' => (string) ($document['reference'] ?? ''),
                        'source_name' => (string) ($document['source_name'] ?? ''),
                        'source_type' => (string) ($document['source_type'] ?? ''),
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
                static fn (array $document): string => (string) ($document['content'] ?? ''),
                $documents
            ))),
        ];
    }

    /**
     * @return array{summary: null, details: null, tradition: string, references: array<int, mixed>, availability: array<string, mixed>}
     */
    public function notRequestedPayload(): array
    {
        return [
            'summary' => null,
            'details' => null,
            'tradition' => 'Catholic',
            'references' => [],
            'availability' => [
                'status' => 'not_requested',
                'requested' => [],
                'available' => [],
                'unavailable' => [],
                'not_requested' => $this->sourceSelection->sourceTypesFor(KnowledgeInterest::Teachings),
                'failed' => [],
            ],
        ];
    }
}
