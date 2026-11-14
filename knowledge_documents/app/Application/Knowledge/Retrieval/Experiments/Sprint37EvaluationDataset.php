<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Retrieval\Experiments;

use App\Domain\Knowledge\Enums\SourceType;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;
use Illuminate\Support\Facades\DB;

final readonly class Sprint37EvaluationDataset
{
    /**
     * @return list<array{id: string, category: string, route: string, question: string, expected_references: list<string>, expected_source_types: list<string>, expected_evidence: list<string>}>
     */
    public function questions(): array
    {
        $questions = [];
        $index = 1;

        $promptsPerItem = max(1, (int) config('retrieval_sprint37.prompts_per_item', 3));

        foreach ((array) config('retrieval_sprint37.question_groups', []) as $group) {
            $category = (string) ($group['category'] ?? '');
            $route = (string) ($group['route'] ?? 'general_semantic');
            $sourceTypes = $this->stringList((array) ($group['source_types'] ?? []));

            foreach ((array) ($group['items'] ?? []) as $item) {
                $references = $this->stringList((array) ($item[0] ?? []));
                $prompts = $this->stringList((array) ($item[1] ?? []));

                foreach (array_slice($prompts, 0, $promptsPerItem) as $prompt) {
                    $questions[] = [
                        'id' => sprintf('s37-q%03d', $index++),
                        'category' => $category,
                        'route' => $route,
                        'question' => $prompt,
                        'expected_references' => $references,
                        'expected_source_types' => $sourceTypes,
                        'expected_evidence' => $references,
                    ];
                }
            }
        }

        return $questions;
    }

    public function version(): string
    {
        return (string) config('retrieval_sprint37.dataset_version', 'catholic-retrieval-integration-v1');
    }

    /**
     * @return array<string, mixed>
     */
    public function validate(?string $category = null, ?int $limit = null): array
    {
        $questions = $this->filteredQuestions($category, $limit);
        $validSourceTypes = SourceType::values();
        $requiredCategories = $this->stringList((array) config('retrieval_sprint37.required_categories', []));
        $categories = array_values(array_unique(array_map(static fn (array $question): string => $question['category'], $questions)));
        $duplicateQuestions = $this->duplicates(array_map(static fn (array $question): string => mb_strtolower($question['question']), $questions));
        $invalidCategories = array_values(array_diff($categories, $requiredCategories));
        $missingCategories = $category === null && $limit === null
            ? array_values(array_diff($requiredCategories, $categories))
            : [];
        $missingReferences = [];
        $malformedReferences = [];
        $unsupportedSourceTypes = [];
        $missingEvidence = [];
        $duplicateExpectedReferences = [];

        foreach ($questions as $question) {
            $references = $question['expected_references'];
            $sourceTypes = $question['expected_source_types'];

            $duplicateReferences = $this->duplicates($references);
            if ($duplicateReferences !== []) {
                $duplicateExpectedReferences[] = [
                    'question_id' => $question['id'],
                    'question' => $question['question'],
                    'references' => $duplicateReferences,
                ];
            }

            $malformed = array_values(array_filter($references, fn (string $reference): bool => ! $this->isWellFormedReference($reference)));
            if ($malformed !== []) {
                $malformedReferences[] = [
                    'question_id' => $question['id'],
                    'question' => $question['question'],
                    'references' => $malformed,
                ];
            }

            $unsupported = array_values(array_diff($sourceTypes, $validSourceTypes));
            if ($unsupported !== []) {
                $unsupportedSourceTypes[] = [
                    'question_id' => $question['id'],
                    'question' => $question['question'],
                    'source_types' => $unsupported,
                ];
            }

            $missing = $this->missingReferences($references, $sourceTypes);
            if ($missing !== []) {
                $missingReferences[] = [
                    'question_id' => $question['id'],
                    'question' => $question['question'],
                    'references' => $missing,
                ];
            }

            if ($question['expected_evidence'] === []) {
                $missingEvidence[] = [
                    'question_id' => $question['id'],
                    'question' => $question['question'],
                ];
            }
        }

        $invalidQuestions = count($duplicateExpectedReferences)
            + count($malformedReferences)
            + count($unsupportedSourceTypes)
            + count($missingReferences)
            + count($missingEvidence);

        return [
            'dataset_version' => $this->version(),
            'dataset_checksum' => $this->fingerprint($this->questions()),
            'total_questions' => count($questions),
            'valid_questions' => max(0, count($questions) - $invalidQuestions),
            'invalid_questions' => $invalidQuestions,
            'category_distribution' => $this->countsBy($questions, 'category'),
            'route_distribution' => $this->countsBy($questions, 'route'),
            'missing_categories' => $missingCategories,
            'invalid_categories' => $invalidCategories,
            'duplicate_questions' => $duplicateQuestions,
            'duplicate_expected_references' => $duplicateExpectedReferences,
            'missing_references' => $missingReferences,
            'malformed_references' => $malformedReferences,
            'unsupported_source_types' => $unsupportedSourceTypes,
            'missing_expected_evidence' => $missingEvidence,
            'corpus_coverage' => $this->corpusCoverage(),
            'reference_checks' => $this->referenceChecks(),
            'is_valid' => $invalidQuestions === 0 && $duplicateQuestions === [] && $invalidCategories === [] && $missingCategories === [],
        ];
    }

    /**
     * @return list<array{id: string, category: string, route: string, question: string, expected_references: list<string>, expected_source_types: list<string>, expected_evidence: list<string>}>
     */
    public function filteredQuestions(?string $category = null, ?int $limit = null): array
    {
        $questions = $this->questions();

        if ($category !== null && $category !== '') {
            $questions = array_values(array_filter(
                $questions,
                static fn (array $question): bool => $question['category'] === $category,
            ));
        }

        return $limit === null ? $questions : array_slice($questions, 0, max(1, $limit));
    }

    /**
     * @param  list<string>  $references
     * @param  list<string>  $sourceTypes
     * @return list<string>
     */
    private function missingReferences(array $references, array $sourceTypes): array
    {
        $existing = KnowledgeDocumentRecord::query()
            ->whereIn('reference', $references)
            ->when($sourceTypes !== [], fn ($query) => $query->whereIn('source_type', $sourceTypes))
            ->pluck('reference')
            ->map(static fn (mixed $reference): string => (string) $reference)
            ->unique()
            ->values()
            ->all();

        return array_values(array_diff($references, $existing));
    }

    private function isWellFormedReference(string $reference): bool
    {
        return preg_match('/^(?:[1-3]\s)?[A-Z][A-Za-z]+(?:\s[A-Za-z]+)*\s\d+:\d+$/', $reference) === 1
            || preg_match('/^CCC\s+\d+$/', $reference) === 1
            || preg_match('/^[A-Z][A-Za-z]+(?:\s[A-Za-z]+)*,\s.+$/', $reference) === 1
            || preg_match('/^Catena Aurea .+\([A-Za-z]+\)$/', $reference) === 1
            || preg_match('/^Confessions\s+\d+\.\d+$/', $reference) === 1
            || preg_match('/^Baltimore Catechism .+$/', $reference) === 1;
    }

    /**
     * @return array<string, mixed>
     */
    private function corpusCoverage(): array
    {
        return [
            'documents' => KnowledgeDocumentRecord::query()->count(),
            'embedded_documents' => KnowledgeDocumentRecord::query()->whereNotNull('embedding')->count(),
            'source_types' => KnowledgeDocumentRecord::query()
                ->select('source_type', DB::raw('count(*) as aggregate'))
                ->groupBy('source_type')
                ->pluck('aggregate', 'source_type')
                ->all(),
            'source_names' => KnowledgeDocumentRecord::query()
                ->select('source_name', DB::raw('count(*) as aggregate'))
                ->groupBy('source_name')
                ->pluck('aggregate', 'source_name')
                ->all(),
            'embedding_dimensions' => KnowledgeDocumentRecord::query()
                ->whereNotNull('embedding_dimensions')
                ->select('embedding_dimensions', DB::raw('count(*) as aggregate'))
                ->groupBy('embedding_dimensions')
                ->pluck('aggregate', 'embedding_dimensions')
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function referenceChecks(): array
    {
        $checks = [];

        foreach ($this->stringList((array) config('retrieval_sprint37.reference_checks', [])) as $reference) {
            $records = KnowledgeDocumentRecord::query()
                ->where('reference', $reference)
                ->orderByRaw("case when source_name = ? then 0 else 1 end", [(string) config('retrieval_sprint37.canonical_bible_source')])
                ->get(['source_type', 'source_name', 'reference']);

            $checks[$reference] = [
                'found' => $records->isNotEmpty(),
                'count' => $records->count(),
                'default_source' => $records->first()?->source_name,
                'sources' => $records->map(static fn (KnowledgeDocumentRecord $record): array => [
                    'source_type' => $record->source_type,
                    'source_name' => $record->source_name,
                ])->values()->all(),
            ];
        }

        return $checks;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, int>
     */
    private function countsBy(array $items, string $key): array
    {
        $counts = [];

        foreach ($items as $item) {
            $value = (string) ($item[$key] ?? 'unknown');
            $counts[$value] = ($counts[$value] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<string>
     */
    private function stringList(array $values): array
    {
        $strings = [];

        foreach ($values as $value) {
            if (is_array($value)) {
                foreach ($value as $nested) {
                    $string = trim((string) $nested);
                    if ($string !== '') {
                        $strings[] = $string;
                    }
                }

                continue;
            }

            $string = trim((string) $value);
            if ($string !== '') {
                $strings[] = $string;
            }
        }

        return array_values($strings);
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    private function duplicates(array $values): array
    {
        $seen = [];
        $duplicates = [];

        foreach ($values as $value) {
            if (isset($seen[$value])) {
                $duplicates[$value] = $value;
            }

            $seen[$value] = true;
        }

        return array_values($duplicates);
    }

    private function fingerprint(mixed $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR));
    }
}
