<?php

declare(strict_types=1);

use App\Application\Knowledge\Importing\Services\ChurchFathersCorpusAuditService;
use App\Application\Knowledge\Importing\DTOs\ProvenanceGateResult;
use App\Application\Knowledge\Importing\DTOs\SourceInventoryItem;
use App\Application\Knowledge\Importing\Services\KnowledgeSourceRegistry;
use App\Application\Knowledge\Importing\Services\ProvenanceGate;
use App\Domain\Knowledge\Enums\CopyrightStatus;
use App\Domain\Knowledge\Enums\SourceInventoryStatus;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    File::deleteDirectory(storage_path('framework/testing/church-fathers-audit'));
    File::ensureDirectoryExists(storage_path('framework/testing/church-fathers-audit'));
});

afterEach(function (): void {
    File::deleteDirectory(storage_path('framework/testing/church-fathers-audit'));
});

it('records the Church Fathers candidate manifest as blocked pending source verification', function (): void {
    $manifest = json_decode(
        File::get(base_path('docs/source-manifests/church-fathers-initial-public-domain-candidates.json')),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );

    expect($manifest['source_id'])->toBe('church_fathers.public_domain_candidate')
        ->and($manifest['copyright_status'])->toBe('requires_verification')
        ->and($manifest['verification_status'])->toBe('requires_verification')
        ->and($manifest['import_allowed'])->toBeFalse()
        ->and($manifest['selected_fathers'])->toContain('Irenaeus of Lyons')
        ->and($manifest['selected_fathers'])->toContain('Augustine')
        ->and($manifest['selected_sources'])->toBe([])
        ->and($manifest['candidate_sources'])->toHaveCount(5);
});

it('blocks a technically valid Church Fathers fixture when provenance is not approved', function (): void {
    config()->set('knowledge_sources', require config_path('knowledge_sources.php'));

    $path = writeChurchFathersAuditFixture('augustine.json', [
        'author' => 'St. Augustine',
        'work' => 'Tractates on the Gospel of John',
        'source_edition' => 'Nicene and Post-Nicene Fathers, Series I',
        'translator' => 'John Gibb',
        'publication_year' => 1888,
        'sections' => [
            [
                'reference' => 'Augustine, Tractates on John, Tractate 1',
                'section' => 'Tractate 1',
                'title' => 'Tractate 1',
                'content' => 'In the beginning was the Word. John 1:1.',
                'scripture_references' => ['John 1:1'],
            ],
        ],
    ]);

    $result = auditChurchFathersPaths([$path]);

    expect($result['decision'])->toBe('BLOCKED - PROVENANCE')
        ->and($result['summary']['technical_complete'])->toBeTrue()
        ->and($result['summary']['records_found'])->toBe(1)
        ->and($result['summary']['scripture_references'])->toBe(1)
        ->and($result['priority_fathers']['found'])->toBe(['augustine'])
        ->and($result['source_checksum'])->toBeString()
        ->and($result['normalized_checksum'])->toBeString()
        ->and($result['import_ready'])->toBeFalse();
});

it('allows a technically valid fixture only when a specific source has approved provenance', function (): void {
    $path = writeChurchFathersAuditFixture('approved.json', [
        'author' => 'St. Augustine',
        'work' => 'Tractates on the Gospel of John',
        'source_edition' => 'Test public-domain fixture',
        'translator' => 'Test Translator',
        'sections' => [
            [
                'reference' => 'Augustine, Tractates on John, Test Tractate',
                'section' => 'Test Tractate',
                'title' => 'Test Tractate',
                'content' => 'In the beginning was the Word. John 1:1.',
                'scripture_references' => ['John 1:1'],
            ],
        ],
    ]);

    $result = app(ChurchFathersCorpusAuditService::class)->audit([$path], new ProvenanceGateResult(
        allowed: true,
        source: new SourceInventoryItem(
            id: 'church_fathers.test_approved',
            type: 'church_fathers',
            name: 'Approved Church Fathers Test Source',
            language: 'en',
            copyrightStatus: CopyrightStatus::PublicDomain,
            verificationStatus: SourceInventoryStatus::Approved,
            importAllowed: true,
            edition: 'Test public-domain fixture',
            license: 'Synthetic test fixture only',
        ),
        provenance: null,
    ));

    expect($result['decision'])->toBe('PASS')
        ->and($result['summary']['technical_complete'])->toBeTrue()
        ->and($result['import_ready'])->toBeTrue();
});

it('detects duplicate records empty records and missing identity metadata', function (): void {
    $path = writeChurchFathersAuditFixture('broken.json', [
        'author' => 'St. Augustine',
        'work' => 'Tractates on the Gospel of John',
        'sections' => [
            ['reference' => 'Duplicate Ref', 'content' => 'Repeated reference.'],
            ['reference' => 'Duplicate Ref', 'content' => 'Repeated reference again.'],
            ['reference' => '', 'content' => 'Missing reference.'],
            ['reference' => 'Empty Ref', 'content' => ''],
        ],
    ]);

    $result = auditChurchFathersPaths([$path]);

    expect($result['summary']['technical_complete'])->toBeFalse()
        ->and($result['summary']['duplicate_records'])->toBe(1)
        ->and($result['summary']['malformed_records'])->toBe(1)
        ->and($result['summary']['empty_records'])->toBe(1)
        ->and($result['summary']['missing_metadata'])->toBe(1)
        ->and($result['duplicate_records'][0]['references'])->toBe(['Duplicate Ref']);
});

it('preserves author work section identity and explicit reference metadata in normalized preview', function (): void {
    $path = writeChurchFathersAuditFixture('athanasius.json', [
        'author' => 'St. Athanasius',
        'work' => 'On the Incarnation',
        'source_edition' => 'Nicene and Post-Nicene Fathers, Series II',
        'translator' => 'Archibald Robertson',
        'sections' => [
            [
                'reference' => 'Athanasius, On the Incarnation, Chapter 8',
                'section' => 'Chapter 8',
                'title' => 'Chapter 8',
                'content' => 'The Word became flesh.',
                'scripture_references' => ['John 1:14'],
                'catechism_references' => ['CCC 456'],
                'church_father_references' => ['Augustine, Tractates on John, Tractate 2'],
            ],
        ],
    ]);

    $result = auditChurchFathersPaths([$path]);
    $record = $result['normalized_format']['records_preview'][0];

    expect($record)
        ->toMatchArray([
            'father' => 'St. Athanasius',
            'father_id' => 'athanasius',
            'work' => 'On the Incarnation',
            'work_id' => 'on_the_incarnation',
            'section' => 'Chapter 8',
            'source_reference' => 'Athanasius, On the Incarnation, Chapter 8',
            'edition' => 'Nicene and Post-Nicene Fathers, Series II',
            'translator' => 'Archibald Robertson',
        ])
        ->and($record['metadata']['scripture_references'])->toBe(['John 1:14'])
        ->and($record['metadata']['catechism_references'])->toBe(['CCC 456'])
        ->and($record['metadata']['church_father_references'])->toBe(['Augustine, Tractates on John, Tractate 2']);
});

it('computes deterministic normalized checksums independent of input order and fixture path', function (): void {
    $sections = [
        ['reference' => 'Athanasius, On the Incarnation, Chapter 8', 'content' => 'The Word became flesh.'],
        ['reference' => 'Athanasius, On the Incarnation, Chapter 9', 'content' => 'He renewed mankind.'],
    ];
    $first = writeChurchFathersAuditFixture('first.json', [
        'author' => 'St. Athanasius',
        'work' => 'On the Incarnation',
        'sections' => $sections,
    ]);
    $second = writeChurchFathersAuditFixture('second.json', [
        'author' => 'St. Athanasius',
        'work' => 'On the Incarnation',
        'sections' => array_reverse($sections),
    ]);

    expect(auditChurchFathersPaths([$first])['normalized_checksum'])
        ->toBe(auditChurchFathersPaths([$second])['normalized_checksum']);
});

it('reports collisions against existing Church Father records without mutating them', function (): void {
    KnowledgeDocumentRecord::factory()->create([
        'source_type' => 'church_father',
        'source_name' => 'St. Athanasius, On the Incarnation',
        'reference' => 'Athanasius, On the Incarnation, Chapter 8',
        'metadata' => [
            'author' => 'St. Athanasius',
            'work' => 'On the Incarnation',
        ],
    ]);

    $before = KnowledgeDocumentRecord::query()->count();
    $path = writeChurchFathersAuditFixture('collision.json', [
        'author' => 'St. Athanasius',
        'work' => 'On the Incarnation',
        'sections' => [
            ['reference' => 'Athanasius, On the Incarnation, Chapter 8', 'content' => 'Incoming content.'],
        ],
    ]);

    $result = auditChurchFathersPaths([$path]);

    expect(KnowledgeDocumentRecord::query()->count())->toBe($before)
        ->and($result['existing_legacy_compatibility']['existing_church_father_documents'])->toBe(1)
        ->and($result['existing_legacy_compatibility']['reference_collisions'])->toHaveCount(1);
});

it('exposes blocked Church Fathers acquisition status from the command as json', function (): void {
    config()->set('knowledge_sources', require config_path('knowledge_sources.php'));

    $exitCode = Artisan::call('knowledge:church-fathers-audit', ['--format' => 'json']);
    $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($exitCode)->toBe(1)
        ->and($payload['decision'])->toBe('BLOCKED - PROVENANCE')
        ->and($payload['import_ready'])->toBeFalse()
        ->and($payload['summary']['files_discovered'])->toBe(0);
});

/**
 * @param  list<string>  $paths
 * @return array<string, mixed>
 */
function auditChurchFathersPaths(array $paths): array
{
    $registry = app(KnowledgeSourceRegistry::class);
    $gate = app(ProvenanceGate::class);
    $audit = app(ChurchFathersCorpusAuditService::class);

    return $audit->audit($paths, $gate->evaluate($registry->resolve('church_fathers'), 'church_fathers.public_domain_candidate'));
}

/**
 * @param  array<string, mixed>  $payload
 */
function writeChurchFathersAuditFixture(string $file, array $payload): string
{
    $path = storage_path('framework/testing/church-fathers-audit/'.$file);
    File::put($path, json_encode(array_merge([
        'source_id' => 'church_fathers.public_domain_candidate',
        'language' => 'en',
    ], $payload), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    return $path;
}
