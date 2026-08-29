<?php

namespace App\Application\Teachings\Services;

use App\Application\Bible\Services\ScriptureReferenceBuilder;
use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Application\Teachings\DTOs\ChurchTeachingDTO;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use Illuminate\Support\Arr;

class TeachingsService
{
    private const REQUESTED_SOURCE_TYPES = ['catechism', 'church_father', 'papal_document', 'council_document'];

    public function __construct(
        private readonly KnowledgeServiceClientInterface $knowledge,
        private readonly ScriptureReferenceBuilder $references
    ) {}

    public function getTeachings(
        string $language,
        string $version,
        string $book,
        int $chapter,
        ?int $verse = null
    ): ChurchTeachingDTO {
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

        return new ChurchTeachingDTO(
            book: $normalizedBook,
            chapter: $chapter,
            verse: $verse,
            teachings: $payload['teachings'],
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
                'query' => $reference.' Catholic teaching doctrine',
                'filters' => [
                    'source_types' => self::REQUESTED_SOURCE_TYPES,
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
     * @return array{teachings: array<string, mixed>, items: array<int, string>}
     */
    private function buildPayload(array $documents): array
    {
        $first = $documents[0] ?? [];
        $available = array_values(array_unique(array_filter(array_map(
            static fn (array $document): string => (string) ($document['source_type'] ?? ''),
            $documents
        ))));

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
                    'requested' => self::REQUESTED_SOURCE_TYPES,
                    'available' => $available,
                    'unavailable' => array_values(array_diff(self::REQUESTED_SOURCE_TYPES, $available)),
                ],
            ],
            'items' => array_values(array_filter(array_map(
                static fn (array $document): string => (string) ($document['content'] ?? ''),
                $documents
            ))),
        ];
    }
}
