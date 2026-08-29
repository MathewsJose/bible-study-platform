<?php

namespace App\Application\History\Services;

use App\Application\Bible\Services\ScriptureReferenceBuilder;
use App\Application\History\DTOs\HistoricalContextDTO;
use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use Illuminate\Support\Arr;

class HistoryService
{
    public function __construct(
        private readonly KnowledgeServiceClientInterface $knowledge,
        private readonly ScriptureReferenceBuilder $references
    ) {}

    public function getHistoricalContext(
        string $language,
        string $version,
        string $book,
        int $chapter,
        ?int $verse = null
    ): HistoricalContextDTO {
        $normalizedBook = $this->references->normalizedBook($book);
        $documents = $this->retrieveDocuments(
            reference: $verse === null
                ? $this->references->chapterReference($book, $chapter)
                : $this->references->verseReference($book, $chapter, $verse),
            book: $this->references->canonicalBook($book),
            chapter: $chapter,
            language: $language,
        );
        $payload = $this->buildPayload($documents);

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
    private function retrieveDocuments(string $reference, string $book, int $chapter, string $language): array
    {
        try {
            $result = $this->knowledge->retrieve([
                'query' => $reference.' historical context commentary',
                'filters' => [
                    'source_types' => ['commentary', 'church_father', 'article'],
                    'book' => $book,
                    'chapter' => $chapter,
                    'language' => $language,
                    'tradition' => 'catholic',
                ],
                'top_k' => 5,
                'context_limit' => 5,
            ]);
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
     * @param  list<array<string, mixed>>  $documents
     * @return array{history: array<string, mixed>, items: array<int, string>}
     */
    private function buildPayload(array $documents): array
    {
        $first = $documents[0] ?? [];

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
                    'requested' => ['commentary', 'church_father', 'article'],
                    'available' => array_values(array_unique(array_filter(array_map(
                        static fn (array $document): string => (string) ($document['source_type'] ?? ''),
                        $documents
                    )))),
                    'unavailable' => [],
                ],
            ],
            'items' => array_values(array_filter(array_map(
                static fn (array $document): string => (string) ($document['content'] ?? ''),
                $documents
            ))),
        ];
    }
}
