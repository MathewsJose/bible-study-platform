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
        ?int $verse = null
    ): HistoricalContextDTO {
        $normalizedBook = $this->references->normalizedBook($book);
        $payload = $this->buildPayload($this->retrieveDocuments($language, $book, $chapter, $verse));

        return new HistoricalContextDTO(
            book: $normalizedBook,
            chapter: $chapter,
            verse: $verse,
            history: $payload['history'],
            items: $payload['items']
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function retrieveDocuments(string $language, string $book, int $chapter, ?int $verse = null): array
    {
        try {
            $result = $this->knowledge->retrieve($this->retrievalPayload($language, $book, $chapter, $verse));
        } catch (KnowledgeServiceException $exception) {
            if ($exception->statusCode === 404) {
                return [];
            }

            throw $exception;
        }

        return array_values(array_filter(
            (array) Arr::get($result->data, 'context', []),
            'is_array'
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function retrievalPayload(string $language, string $book, int $chapter, ?int $verse = null): array
    {
        $reference = $verse === null
            ? $this->references->chapterReference($book, $chapter)
            : $this->references->verseReference($book, $chapter, $verse);

        return [
            'query' => $reference.' historical context commentary',
            'filters' => [
                'source_types' => $this->sourceSelection->sourceTypesFor(KnowledgeInterest::History),
                'book' => $this->references->canonicalBook($book),
                'chapter' => $chapter,
                'language' => $language,
                'tradition' => 'catholic',
            ],
            'top_k' => 5,
            'context_limit' => 5,
        ];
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
