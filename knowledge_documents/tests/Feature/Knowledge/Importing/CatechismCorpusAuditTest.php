<?php

declare(strict_types=1);

use App\Application\Knowledge\Importing\Services\CatechismCorpusAuditService;
use App\Application\Knowledge\Importing\Services\KnowledgeSourceRegistry;
use App\Application\Knowledge\Importing\Services\ProvenanceGate;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    config()->set('knowledge_sources', require config_path('knowledge_sources.php'));
    File::deleteDirectory(storage_path('framework/testing/ccc-audit'));
    File::ensureDirectoryExists(storage_path('framework/testing/ccc-audit'));
});

afterEach(function (): void {
    File::deleteDirectory(storage_path('framework/testing/ccc-audit'));
});

it('keeps the configured CCC source blocked until provenance is manually approved', function (): void {
    $source = app(KnowledgeSourceRegistry::class)
        ->resolve('catechism')
        ->identifier();
    $configuredSource = collect(config('knowledge_sources.sources'))->firstWhere('id', 'catechism.ccc');

    expect($source)->toBe('catechism')
        ->and($configuredSource)
        ->not->toBeNull()
        ->and($configuredSource['copyright_status'])->toBe('permission_required')
        ->and($configuredSource['verification_status'])->toBe('requires_verification')
        ->and($configuredSource['import_allowed'])->toBeFalse();
});

it('records the CCC source manifest as blocked pending provenance verification', function (): void {
    $manifest = json_decode(
        File::get(base_path('docs/source-manifests/catechism-ccc-english-us.json')),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );

    expect($manifest['source_id'])->toBe('catechism.ccc')
        ->and($manifest['source_url'])->toBe('https://www.usccb.org/catechism-of-the-catholic-church')
        ->and($manifest['copyright_status'])->toBe('permission_required')
        ->and($manifest['verification_status'])->toBe('requires_verification')
        ->and($manifest['import_allowed'])->toBeFalse()
        ->and($manifest['expected_paragraph_min'])->toBe(1)
        ->and($manifest['expected_paragraph_max'])->toBe(2865);
});

it('blocks a technically complete CCC fixture when provenance is not approved', function (): void {
    $path = writeCccAuditFixture('complete.json', completeCccParagraphs());

    $result = auditCccPaths([$path]);

    expect($result['decision'])->toBe('BLOCKED - PROVENANCE')
        ->and($result['summary']['technical_complete'])->toBeTrue()
        ->and($result['summary']['paragraph_count'])->toBe(2865)
        ->and($result['summary']['unique_paragraph_count'])->toBe(2865)
        ->and($result['summary']['missing_paragraph_numbers'])->toBe(0)
        ->and($result['source_checksum'])->toBeString()
        ->and($result['normalized_checksum'])->toBeString()
        ->and($result['import_ready'])->toBeFalse()
        ->and($result['blocking_reasons'])->toContain('Source [catechism.ccc] is not approved for import.');
});

it('passes technical readiness only when the source inventory is approved in configuration', function (): void {
    config()->set('knowledge_sources.sources', [
        approvedCccSourceConfig(),
    ]);

    $path = writeCccAuditFixture('complete.json', completeCccParagraphs());

    $result = auditCccPaths([$path]);

    expect($result['decision'])->toBe('PASS')
        ->and($result['summary']['technical_complete'])->toBeTrue()
        ->and($result['import_ready'])->toBeTrue();
});

it('detects incomplete, duplicate, malformed, and empty CCC records', function (): void {
    $path = writeCccAuditFixture('broken.json', [
        ['number' => 1, 'content' => 'The life of man is to know and love God.'],
        ['number' => 1, 'content' => 'Duplicate paragraph number.'],
        ['number' => 'not-a-number', 'content' => 'Malformed paragraph number.'],
        ['number' => 3, 'content' => ''],
    ]);

    $result = auditCccPaths([$path]);

    expect($result['summary']['technical_complete'])->toBeFalse()
        ->and($result['summary']['missing_paragraph_numbers'])->toBe(2863)
        ->and($result['summary']['duplicate_paragraph_numbers'])->toBe(1)
        ->and($result['summary']['malformed_paragraph_numbers'])->toBe(1)
        ->and($result['summary']['empty_paragraphs'])->toBe(1)
        ->and($result['duplicate_paragraph_numbers'][0]['paragraph_number'])->toBe(1)
        ->and($result['malformed_paragraph_numbers'][0])->toContain('broken.json:index 2')
        ->and($result['empty_paragraphs'][0])->toBe('CCC 3');
});

it('computes deterministic normalized checksums independent of input order', function (): void {
    $forward = writeCccAuditFixture('forward.json', completeCccParagraphs());
    $reverse = writeCccAuditFixture('reverse.json', array_reverse(completeCccParagraphs()));

    $forwardResult = auditCccPaths([$forward]);
    $reverseResult = auditCccPaths([$reverse]);

    expect($forwardResult['normalized_checksum'])->toBe($reverseResult['normalized_checksum']);
});

it('reports existing CCC reference collisions without mutating the database', function (): void {
    KnowledgeDocumentRecord::factory()->create([
        'source_type' => 'catechism',
        'source_name' => 'Catechism of the Catholic Church',
        'reference' => 'CCC 1',
    ]);
    KnowledgeDocumentRecord::factory()->create([
        'source_type' => 'catechism',
        'source_name' => 'Legacy CCC Fixture',
        'reference' => 'CCC 2',
    ]);

    $before = KnowledgeDocumentRecord::query()->count();
    $path = writeCccAuditFixture('collisions.json', [
        ['number' => 1, 'content' => 'Incoming paragraph one.'],
        ['number' => 2, 'content' => 'Incoming paragraph two.'],
    ]);

    $result = auditCccPaths([$path]);

    expect(KnowledgeDocumentRecord::query()->count())->toBe($before)
        ->and($result['existing_legacy_compatibility']['existing_catechism_documents'])->toBe(2)
        ->and($result['existing_legacy_compatibility']['same_source_reference_collisions'])->toHaveCount(1)
        ->and($result['existing_legacy_compatibility']['cross_source_reference_collisions'])->toHaveCount(1);
});

it('exposes blocked CCC acquisition status from the command as json', function (): void {
    $exitCode = Artisan::call('knowledge:ccc-audit', ['--format' => 'json']);
    $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($exitCode)->toBe(1)
        ->and($payload['decision'])->toBe('BLOCKED - PROVENANCE')
        ->and($payload['import_ready'])->toBeFalse();
});

/**
 * @param  list<string>  $paths
 * @return array<string, mixed>
 */
function auditCccPaths(array $paths): array
{
    $registry = app(KnowledgeSourceRegistry::class);
    $gate = app(ProvenanceGate::class);
    $audit = app(CatechismCorpusAuditService::class);

    return $audit->audit($paths, $gate->evaluate($registry->resolve('catechism'), 'catechism.ccc'));
}

/**
 * @param  list<array<string, mixed>>  $paragraphs
 */
function writeCccAuditFixture(string $file, array $paragraphs): string
{
    $path = storage_path('framework/testing/ccc-audit/'.$file);
    File::put($path, json_encode([
        'source_id' => 'catechism.ccc',
        'catechism' => 'Catechism of the Catholic Church',
        'source_edition' => 'Representative test edition',
        'language' => 'en',
        'paragraphs' => $paragraphs,
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    return $path;
}

/**
 * @return list<array<string, mixed>>
 */
function completeCccParagraphs(): array
{
    $paragraphs = [];

    for ($number = 1; $number <= 2865; $number++) {
        $paragraphs[] = [
            'number' => $number,
            'title' => 'CCC '.$number,
            'content' => 'Representative CCC paragraph '.$number.'.',
            'hierarchy' => [
                'part' => 'Part '.(int) ceil($number / 800),
                'section' => 'Section '.(int) ceil($number / 400),
                'chapter' => 'Chapter '.(int) ceil($number / 120),
                'article' => 'Article '.(int) ceil($number / 40),
            ],
        ];
    }

    return $paragraphs;
}

/**
 * @return array<string, mixed>
 */
function approvedCccSourceConfig(): array
{
    return [
        'id' => 'catechism.ccc',
        'type' => 'catechism',
        'name' => 'Catechism of the Catholic Church',
        'language' => 'en',
        'edition' => 'Representative test edition',
        'source_url' => 'https://example.test/ccc',
        'license_url' => 'https://example.test/license',
        'license' => 'Test-only verified license fixture',
        'copyright_status' => 'licensed',
        'verification_status' => 'approved',
        'rights_notes' => 'Test-only source inventory override.',
        'expected_document_count' => 2865,
        'expected_references' => [],
        'import_allowed' => true,
    ];
}
