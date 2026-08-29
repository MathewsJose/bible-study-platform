<?php

namespace App\Application\Bible\Services;

use App\Application\Bible\DTOs\BibleChapterDTO;
use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class BibleService
{
    public function __construct(
        private readonly KnowledgeServiceClientInterface $knowledge,
        private readonly ScriptureReferenceBuilder $references
    ) {}

    public function getBibleChapter(
        string $language,
        string $version,
        string $book,
        int $chapter
    ): ?BibleChapterDTO {
        $normalizedBook = $this->references->normalizedBook($book);
        $reference = $this->references->chapterReference($book, $chapter);

        try {
            $result = $this->knowledge->resolveReference($reference, [
                'source_type' => 'bible_chapter',
                'translation' => $this->translation($version),
            ]);
        } catch (KnowledgeServiceException $exception) {
            if ($exception->statusCode === 404) {
                return null;
            }

            throw $exception;
        }

        $document = (array) Arr::get($result->data, 'document', []);
        $metadata = (array) ($document['metadata'] ?? []);
        $verses = $this->verses($document);

        if ($verses === []) {
            return null;
        }

        return new BibleChapterDTO(
            book: $normalizedBook,
            chapter: $chapter,
            version: $version,
            language: $language,
            verses: $verses,
            sourceName: (string) ($document['source_name'] ?? ''),
            sourceType: (string) ($document['source_type'] ?? ''),
            reference: (string) ($document['reference'] ?? $reference),
            metadata: [
                'source_name' => (string) ($document['source_name'] ?? ''),
                'source_type' => (string) ($document['source_type'] ?? ''),
                'reference' => (string) ($document['reference'] ?? $reference),
                'translation' => (string) ($metadata['translation'] ?? $version),
                'license' => $metadata['license'] ?? null,
                'source_url' => $metadata['source_url'] ?? null,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<int, array<string, mixed>>
     */
    private function verses(array $document): array
    {
        $metadataVerses = (array) Arr::get($document, 'metadata.verses', []);

        if ($metadataVerses !== []) {
            return array_values(array_map(
                static fn (array $verse): array => [
                    'verse' => (int) ($verse['verse'] ?? 0),
                    'text' => (string) ($verse['text'] ?? ''),
                    'reference' => (string) ($verse['reference'] ?? ''),
                ],
                array_filter($metadataVerses, 'is_array')
            ));
        }

        return $this->parseChapterContent((string) ($document['content'] ?? ''));
    }

    /**
     * @return array<int, array{verse: int, text: string}>
     */
    private function parseChapterContent(string $content): array
    {
        preg_match_all('/\[(\d+)\]\s*(.*?)(?=\s*\[\d+\]\s*|$)/s', $content, $matches, PREG_SET_ORDER);

        return array_values(array_map(
            static fn (array $match): array => [
                'verse' => (int) $match[1],
                'text' => Str::of((string) $match[2])->squish()->toString(),
            ],
            $matches
        ));
    }

    private function translation(string $version): string
    {
        return match (Str::of($version)->lower()->replace('-', '_')->toString()) {
            'drb', 'douay', 'douay_rheims' => 'douay_rheims',
            default => Str::of($version)->lower()->replace('-', '_')->toString(),
        };
    }
}
