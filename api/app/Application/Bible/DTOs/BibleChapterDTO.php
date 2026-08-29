<?php

namespace App\Application\Bible\DTOs;

class BibleChapterDTO
{
    /**
     * @param  array<int, array<string, mixed>>  $verses
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public readonly string $book,
        public readonly int $chapter,
        public readonly string $version,
        public readonly string $language,
        public readonly array $verses,
        public readonly ?string $sourceName = null,
        public readonly ?string $sourceType = null,
        public readonly ?string $reference = null,
        public readonly array $metadata = []
    ) {}
}
