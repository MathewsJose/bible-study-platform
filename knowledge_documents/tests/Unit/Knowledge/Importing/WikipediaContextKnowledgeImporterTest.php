<?php

declare(strict_types=1);

use App\Application\Knowledge\Importing\DTOs\RawKnowledgeDocument;
use App\Domain\Knowledge\Enums\SourceType;
use App\Infrastructure\Knowledge\Importing\WikipediaContextKnowledgeImporter;

function wikipediaContextRawDocument(array $records): RawKnowledgeDocument
{
    $contents = json_encode(['records' => $records], JSON_THROW_ON_ERROR);
    $path = tempnam(sys_get_temp_dir(), 'wikipedia-context-');

    if ($path === false || file_put_contents($path, $contents) === false) {
        throw new RuntimeException('Unable to create the Wikipedia context test fixture.');
    }

    return new RawKnowledgeDocument(
        sourceIdentifier: 'wikipedia_context',
        path: $path,
        checksum: hash('sha256', $contents),
        contents: $contents,
        metadata: [
            'source_identifier' => 'article.wikipedia.john_context',
            'source_type' => 'article',
            'source_name' => 'Wikipedia John Gospel Context',
            'source_version' => 'snapshot:2026-11-20',
        ],
    );
}

function wikipediaContextFixtureRecord(array $overrides = []): array
{
    return array_merge([
        'id' => 'john-2-geographical-cana',
        'category' => 'geographical',
        'book' => 'John',
        'chapter' => 2,
        'reference' => 'John 2:1-11',
        'title' => 'Geographical setting: Cana in Galilee',
        'summary' => 'The narrative places Cana in Galilee, but the modern identification is disputed.',
        'source_article_title' => 'Wedding at Cana',
        'source_url' => 'https://en.wikipedia.org/wiki/Wedding_at_Cana',
        'source_revision' => null,
        'source_excerpt' => 'Several villages in Galilee are possible candidates.',
        'retrieved_at' => '2026-11-20',
    ], $overrides);
}

it('supports only the curated John Wikipedia context import file', function (): void {
    $importer = new WikipediaContextKnowledgeImporter();

    expect($importer->supports('/imports/wikipedia-john-context.json'))->toBeTrue()
        ->and($importer->supports('/imports/other.json'))->toBeFalse()
        ->and($importer->identifier())->toBe('wikipedia_context');
});

it('validates and normalizes separate context categories with their source text', function (): void {
    $importer = new WikipediaContextKnowledgeImporter();
    $rawDocument = wikipediaContextRawDocument([wikipediaContextFixtureRecord()]);

    expect($importer->validate($rawDocument)->valid)->toBeTrue();

    $document = $importer->normalize($rawDocument)[0];

    expect($document->sourceType)->toBe(SourceType::Article->value)
        ->and($document->reference)->toBe('John 2:1-11 [geographical]')
        ->and($document->content)->toContain('The narrative places Cana in Galilee')
        ->and($document->content)->toContain('Several villages in Galilee are possible candidates.')
        ->and($document->metadata['context_category'])->toBe('geographical')
        ->and($document->metadata['book'])->toBe('John')
        ->and($document->metadata['chapter'])->toBe(2)
        ->and($document->metadata['source_url'])->toBe('https://en.wikipedia.org/wiki/Wedding_at_Cana')
        ->and($document->metadata['license'])->toBe('CC BY-SA 4.0');
});

it('rejects records without their supporting text or unique chapter reference', function (): void {
    $importer = new WikipediaContextKnowledgeImporter();
    $first = wikipediaContextFixtureRecord();
    $second = wikipediaContextFixtureRecord([
        'id' => 'john-2-second-record',
        'source_excerpt' => '',
    ]);
    $result = $importer->validate(wikipediaContextRawDocument([$first, $second]));

    expect($result->valid)->toBeFalse()
        ->and($result->errors)->toContain('Wikipedia context record [john-2-second-record] requires supporting source text.')
        ->and($result->errors)->toContain('Duplicate Wikipedia context reference [John 2:1-11].');
});
