<?php

declare(strict_types=1);

use App\Application\Knowledge\DTOs\KnowledgeDocumentData;
use App\Application\Knowledge\Retrieval\DTOs\RetrievalCandidate;

it('includes source attribution metadata without exposing internal provenance fields', function (): void {
    $document = new KnowledgeDocumentData(
        id: 'document-1',
        sourceType: 'article',
        sourceName: 'Wikipedia',
        tradition: 'catholic',
        reference: 'John 2:1-11 [geographical]',
        title: 'Geographical setting: Cana in Galilee',
        content: 'Cana is in Galilee. Source text from Wikipedia: “Several villages…”',
        metadata: [
            'source_url' => 'https://en.wikipedia.org/wiki/Wedding_at_Cana',
            'source_article_title' => 'Wedding at Cana',
            'license' => 'CC BY-SA 4.0',
            'source_path' => '/private/import/path.json',
            'rights_notes' => 'Internal provenance note',
        ],
        createdAt: '2026-11-20T00:00:00+00:00',
        updatedAt: '2026-11-20T00:00:00+00:00',
        embeddingStatus: 'ready',
    );

    $candidate = new RetrievalCandidate(
        document: $document,
        score: 0.9,
        scoreBreakdown: ['lexical' => 0.9],
        stages: ['lexical'],
    );

    expect($candidate->toArray()['metadata'])->toBe([
        'source_url' => 'https://en.wikipedia.org/wiki/Wedding_at_Cana',
        'source_article_title' => 'Wedding at Cana',
        'license' => 'CC BY-SA 4.0',
    ]);
});
