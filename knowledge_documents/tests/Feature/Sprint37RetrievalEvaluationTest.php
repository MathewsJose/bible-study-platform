<?php

declare(strict_types=1);

use App\Application\Knowledge\Retrieval\Experiments\Sprint37EvaluationDataset;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;

function configureSprint37TestDataset(string $scriptureReference = 'Zephaniah 999:999', string $fatherReference = 'Sprint Father, Test Work'): void
{
    config()->set('retrieval_sprint37.required_categories', ['exact_reference', 'church_father']);
    config()->set('retrieval_sprint37.reference_checks', [$scriptureReference]);
    config()->set('retrieval_sprint37.question_groups', [
        [
            'category' => 'exact_reference',
            'route' => 'exact_reference',
            'source_types' => ['bible_verse'],
            'items' => [
                [$scriptureReference, ['What does '.$scriptureReference.' say?', 'Read '.$scriptureReference.'.']],
            ],
        ],
        [
            'category' => 'church_father',
            'route' => 'general_semantic',
            'source_types' => ['church_father', 'bible_verse'],
            'items' => [
                [[$fatherReference, $scriptureReference], ['Which sources include the Sprint Father test work?']],
            ],
        ],
    ]);
}

it('expands and validates the Sprint 37 dataset against available corpus references', function (): void {
    configureSprint37TestDataset();

    KnowledgeDocumentRecord::factory()->create([
        'source_type' => 'bible_verse',
        'source_name' => 'Douay-Rheims Bible',
        'reference' => 'Zephaniah 999:999',
    ]);
    KnowledgeDocumentRecord::factory()->create([
        'source_type' => 'church_father',
        'source_name' => 'St. Thomas Aquinas, Catena Aurea',
        'reference' => 'Sprint Father, Test Work',
    ]);

    $dataset = app(Sprint37EvaluationDataset::class);
    $validation = $dataset->validate();

    expect($dataset->questions())->toHaveCount(3)
        ->and($validation['is_valid'])->toBeTrue()
        ->and($validation['total_questions'])->toBe(3)
        ->and($validation['duplicate_questions'])->toBe([])
        ->and($validation['missing_references'])->toBe([]);
});

it('reports missing Sprint 37 references without mutating documents', function (): void {
    configureSprint37TestDataset('Zephaniah 999:998', 'Sprint Father, Missing Work');
    $before = KnowledgeDocumentRecord::query()->count();

    $validation = app(Sprint37EvaluationDataset::class)->validate();

    expect($validation['is_valid'])->toBeFalse()
        ->and($validation['missing_references'])->not->toBeEmpty()
        ->and(KnowledgeDocumentRecord::query()->count())->toBe($before);
});

it('runs the Sprint 37 command in validate-only mode', function (): void {
    configureSprint37TestDataset();
    KnowledgeDocumentRecord::factory()->create([
        'source_type' => 'bible_verse',
        'source_name' => 'Douay-Rheims Bible',
        'reference' => 'Zephaniah 999:999',
    ]);
    KnowledgeDocumentRecord::factory()->create([
        'source_type' => 'church_father',
        'source_name' => 'St. Thomas Aquinas, Catena Aurea',
        'reference' => 'Sprint Father, Test Work',
    ]);

    $this->artisan('evaluate:sprint37', ['--validate-only' => true])
        ->expectsOutputToContain('Sprint 37 Catholic Retrieval Integration Evaluation')
        ->expectsOutputToContain('Questions: 3')
        ->assertSuccessful();
});
