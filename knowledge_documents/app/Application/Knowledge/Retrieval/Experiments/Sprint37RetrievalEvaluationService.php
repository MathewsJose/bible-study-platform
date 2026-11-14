<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Retrieval\Experiments;

use App\Application\Knowledge\DTOs\HybridRankedKnowledgeDocumentData;
use App\Application\Knowledge\DTOs\RankedKnowledgeDocumentData;
use App\Application\Knowledge\Exceptions\EmbeddingProviderUnavailableException;
use App\Application\Knowledge\Retrieval\DTOs\RetrievalContextDocument;
use App\Application\Knowledge\Retrieval\Services\RetrievalEngine;
use App\Application\Knowledge\Services\HybridSearchService;
use App\Application\Knowledge\Services\LexicalSearchService;
use App\Application\Knowledge\Services\SemanticSearchService;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRelationshipRecord;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class Sprint37RetrievalEvaluationService
{
    public function __construct(
        private Sprint37EvaluationDataset $dataset,
        private RetrievalEngine $retrieval,
        private ScriptureRoutingSearchService $scriptureRouting,
        private SemanticSearchService $semantic,
        private LexicalSearchService $lexical,
        private HybridSearchService $hybrid,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function run(string $mode = 'all', ?string $category = null, ?int $limit = null, bool $validateOnly = false): array
    {
        $startedAt = microtime(true);
        $before = $this->productionState();
        $validation = $this->dataset->validate($category, $limit);
        $questions = $this->dataset->filteredQuestions($category, $limit);
        $modes = $mode === 'all' ? $this->configuredModes() : [$mode];
        $results = [];

        if (! $validateOnly && $questions !== []) {
            foreach ($modes as $modeName) {
                $results[$modeName] = $this->evaluateMode($modeName, $questions);
            }
        }

        $after = $this->productionState();

        return [
            'decision' => $this->decision($validation, $results, $before, $after, $validateOnly),
            'experiment' => [
                'version' => (string) config('retrieval_sprint37.experiment_version'),
                'dataset_version' => $this->dataset->version(),
                'dataset_checksum' => $validation['dataset_checksum'],
                'config_checksum' => $this->fingerprint(config('retrieval_sprint37')),
                'timestamp' => now()->toIso8601String(),
                'runtime_ms' => $this->elapsedMs($startedAt),
                'validate_only' => $validateOnly,
            ],
            'dataset_validation' => $validation,
            'modes' => $results,
            'category_metrics' => $this->categoryMetrics($results),
            'source_metrics' => $this->sourceMetrics($results),
            'failure_taxonomy' => $this->failureTaxonomy($results),
            'production_safety' => [
                'before' => $before,
                'after' => $after,
                'unchanged' => $before === $after,
                'scripture_router_enabled' => (bool) config('retrieval.scripture_router.enabled', false),
            ],
            'gap_analysis' => $this->gapAnalysis($results, $validation),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @return array<string, mixed>
     */
    private function evaluateMode(string $mode, array $questions): array
    {
        if (! in_array($mode, [...$this->configuredModes(), ...$this->optionalModes()], true)) {
            return [
                'status' => 'blocked',
                'blocking_reason' => 'Unsupported Sprint 37 mode: '.$mode,
            ];
        }

        $rowsByK = [];
        $metrics = [];

        foreach ((array) config('retrieval_sprint37.top_k', [5, 10]) as $topK) {
            $topK = (int) $topK;
            $rows = [];
            $startedAt = microtime(true);

            foreach ($questions as $question) {
                $rows[] = $this->evaluateQuestion($question, $mode, $topK);
            }

            $rowsByK[$topK] = $rows;
            $metrics['k'.$topK] = $this->summarize($rows, $startedAt);
        }

        return $metrics + [
            'per_category' => $this->summarizeRowsBy($rowsByK[5] ?? [], 'category'),
            'per_route' => $this->summarizeRowsBy($rowsByK[5] ?? [], 'expected_route'),
            'failure_examples' => array_slice(array_values(array_filter($rowsByK[5] ?? [], static fn (array $row): bool => ! (bool) $row['hit'])), 0, 15),
            'latency' => $this->latencySummary($rowsByK[5] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $question
     * @return array<string, mixed>
     */
    private function evaluateQuestion(array $question, string $mode, int $topK): array
    {
        $startedAt = microtime(true);

        try {
            $retrieved = $this->retrieve((string) $question['question'], $mode, $topK);
            $blocked = null;
        } catch (EmbeddingProviderUnavailableException $exception) {
            $retrieved = [];
            $blocked = $exception->getMessage();
        } catch (Throwable $exception) {
            $retrieved = [];
            $blocked = $exception->getMessage();
        }

        $references = array_values(array_map(static fn (array $row): string => (string) ($row['reference'] ?? ''), $retrieved));
        $expected = array_values(array_map('strval', $question['expected_references']));
        $relevant = array_values(array_unique(array_intersect($references, $expected)));
        $rank = $this->firstRelevantRank($references, $expected);
        $sourceCoverage = $this->sourceCoverage($retrieved, $question['expected_source_types']);
        $failure = $relevant === [] ? $this->classifyFailure($question, $retrieved, $mode, $blocked) : null;

        return [
            'question_id' => $question['id'],
            'category' => $question['category'],
            'expected_route' => $question['route'],
            'mode' => $mode,
            'question' => $question['question'],
            'expected_references' => $expected,
            'expected_source_types' => $question['expected_source_types'],
            'retrieved_references' => $references,
            'retrieved_source_types' => array_values(array_unique(array_map(static fn (array $row): string => (string) ($row['source_type'] ?? ''), $retrieved))),
            'hit' => $relevant !== [],
            'precision' => $retrieved === [] ? 0.0 : round(count($relevant) / count($retrieved), 6),
            'recall' => $expected === [] ? 0.0 : round(count($relevant) / count($expected), 6),
            'reciprocal_rank' => $rank === null ? 0.0 : round(1 / $rank, 6),
            'ndcg' => $this->ndcg($references, $expected),
            'source_coverage' => $sourceCoverage['coverage'],
            'citation_integrity' => $this->citationIntegrity($retrieved),
            'failure_type' => $failure,
            'blocking_reason' => $blocked,
            'execution_time_ms' => $this->elapsedMs($startedAt),
            'top_results' => array_slice($retrieved, 0, min(5, $topK)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function retrieve(string $query, string $mode, int $topK): array
    {
        return match ($mode) {
            'production_baseline' => $this->fromRetrievalContext($this->retrieval->retrieve($query, 'search', topK: $topK, contextLimit: $topK, includeExplanations: false)->context),
            'scripture_router' => $this->scriptureRouting->search($query, 'hybrid_router', $topK)->toArray()['results'],
            'lexical' => $this->fromRanked($this->lexical->search($query, $topK)),
            'hybrid' => $this->fromRanked($this->hybrid->search($query, $topK, 0.0)),
            'vector' => $this->fromRanked($this->semantic->search($query, $topK, 0.0)),
            'doctrinal_combined' => $this->scriptureRouting->search($query, 'doctrinal_route', $topK)->toArray()['results'],
            default => [],
        };
    }

    /**
     * @param  list<RetrievalContextDocument>  $documents
     * @return list<array<string, mixed>>
     */
    private function fromRetrievalContext(array $documents): array
    {
        return array_map(static fn (RetrievalContextDocument $document): array => $document->toArray(false), $documents);
    }

    /**
     * @param  list<RankedKnowledgeDocumentData|HybridRankedKnowledgeDocumentData>  $documents
     * @return list<array<string, mixed>>
     */
    private function fromRanked(array $documents): array
    {
        return array_map(static fn (RankedKnowledgeDocumentData|HybridRankedKnowledgeDocumentData $document): array => [
            'id' => $document->document->id,
            'source_type' => $document->document->sourceType,
            'source_name' => $document->document->sourceName,
            'tradition' => $document->document->tradition,
            'reference' => $document->document->reference,
            'title' => $document->document->title,
            'score' => $document->score,
            'score_breakdown' => $document instanceof HybridRankedKnowledgeDocumentData ? $document->scoreBreakdown : ['score' => $document->score],
        ], $documents);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function summarize(array $rows, float $startedAt): array
    {
        $total = max(1, count($rows));

        return [
            'questions' => count($rows),
            'hit_rate' => round(count(array_filter($rows, static fn (array $row): bool => (bool) $row['hit'])) / $total, 6),
            'precision' => $this->mean($rows, 'precision'),
            'recall' => $this->mean($rows, 'recall'),
            'mrr' => $this->mean($rows, 'reciprocal_rank'),
            'ndcg' => $this->mean($rows, 'ndcg'),
            'source_coverage' => $this->mean($rows, 'source_coverage'),
            'citation_integrity' => $this->mean($rows, 'citation_integrity'),
            'latency_ms' => $this->elapsedMs($startedAt),
            'latency' => $this->latencySummary($rows),
            'failed_count' => count(array_filter($rows, static fn (array $row): bool => ! (bool) $row['hit'])),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function summarizeRowsBy(array $rows, string $field): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $groups[(string) $row[$field]][] = $row;
        }

        $summary = [];
        foreach ($groups as $group => $groupRows) {
            $summary[$group] = $this->summarize($groupRows, microtime(true));
        }

        ksort($summary);

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $results
     * @return array<string, mixed>
     */
    private function categoryMetrics(array $results): array
    {
        $metrics = [];

        foreach ($results as $mode => $result) {
            if (isset($result['per_category'])) {
                $metrics[$mode] = $result['per_category'];
            }
        }

        return $metrics;
    }

    /**
     * @param  array<string, mixed>  $results
     * @return array<string, mixed>
     */
    private function sourceMetrics(array $results): array
    {
        $metrics = [];

        foreach ($results as $mode => $result) {
            $rows = $result['failure_examples'] ?? [];
            $metrics[$mode] = [
                'failure_source_types' => $this->countNested($rows, 'retrieved_source_types'),
            ];
        }

        return $metrics;
    }

    /**
     * @param  array<string, mixed>  $results
     * @return array<string, mixed>
     */
    private function failureTaxonomy(array $results): array
    {
        $taxonomy = [];

        foreach ($results as $mode => $result) {
            $failures = [];

            foreach ((array) ($result['failure_examples'] ?? []) as $row) {
                $type = (string) ($row['failure_type'] ?? 'unknown');
                $failures[$type] = ($failures[$type] ?? 0) + 1;
            }

            ksort($failures);
            $taxonomy[$mode] = $failures;
        }

        return $taxonomy;
    }

    /**
     * @param  array<string, mixed>  $validation
     * @return array<string, mixed>
     */
    private function gapAnalysis(array $results, array $validation): array
    {
        return [
            'ccc_status' => 'PAUSED - evaluate only against the existing small CCC corpus.',
            'church_father_status' => 'BLOCKED for new acquisition - evaluate only against the existing small Church Father corpus.',
            'missing_reference_count' => count((array) $validation['missing_references']),
            'likely_corpus_gap_failures' => array_sum(array_map(
                static fn (array $counts): int => (int) ($counts['corpus_gap'] ?? 0),
                $this->failureTaxonomy($results),
            )),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function productionState(): array
    {
        return [
            'documents' => KnowledgeDocumentRecord::query()->count(),
            'bible_verses' => KnowledgeDocumentRecord::query()->where('source_type', 'bible_verse')->count(),
            'bible_chapters' => KnowledgeDocumentRecord::query()->where('source_type', 'bible_chapter')->count(),
            'catechism' => KnowledgeDocumentRecord::query()->where('source_type', 'catechism')->count(),
            'church_fathers' => KnowledgeDocumentRecord::query()->where('source_type', 'church_father')->count(),
            'embedded_documents' => KnowledgeDocumentRecord::query()->whereNotNull('embedding')->count(),
            'embedding_dimensions' => KnowledgeDocumentRecord::query()
                ->whereNotNull('embedding_dimensions')
                ->select('embedding_dimensions', DB::raw('count(*) as aggregate'))
                ->groupBy('embedding_dimensions')
                ->pluck('aggregate', 'embedding_dimensions')
                ->all(),
            'source_names' => KnowledgeDocumentRecord::query()
                ->select('source_name', DB::raw('count(*) as aggregate'))
                ->groupBy('source_name')
                ->pluck('aggregate', 'source_name')
                ->all(),
            'graph_nodes' => KnowledgeDocumentRecord::query()->count(),
            'graph_edges' => KnowledgeDocumentRelationshipRecord::query()->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validation
     * @param  array<string, mixed>  $results
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function decision(array $validation, array $results, array $before, array $after, bool $validateOnly): string
    {
        if (! (bool) $validation['is_valid']) {
            return 'BLOCKED';
        }

        if ($before !== $after) {
            return 'REGRESSION';
        }

        if ($validateOnly || $results === []) {
            return 'INCONCLUSIVE';
        }

        $router = $results['scripture_router']['k5'] ?? null;
        if (is_array($router) && (float) $router['hit_rate'] >= 0.654321 && (float) $router['mrr'] >= 0.561111) {
            return 'PASS';
        }

        return 'INCONCLUSIVE';
    }

    /**
     * @param  list<array<string, mixed>>  $retrieved
     * @param  list<string>  $expectedSourceTypes
     * @return array{coverage: float, found_source_types: list<string>, missing_source_types: list<string>}
     */
    private function sourceCoverage(array $retrieved, array $expectedSourceTypes): array
    {
        $retrievedSourceTypes = array_values(array_unique(array_filter(array_map(
            static fn (array $row): string => (string) ($row['source_type'] ?? ''),
            $retrieved,
        ))));

        $found = array_values(array_intersect($expectedSourceTypes, $retrievedSourceTypes));
        $missing = array_values(array_diff($expectedSourceTypes, $retrievedSourceTypes));

        return [
            'coverage' => $expectedSourceTypes === [] ? 1.0 : round(count($found) / count($expectedSourceTypes), 6),
            'found_source_types' => $found,
            'missing_source_types' => $missing,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $retrieved
     */
    private function citationIntegrity(array $retrieved): float
    {
        if ($retrieved === []) {
            return 0.0;
        }

        $valid = 0;
        foreach ($retrieved as $row) {
            if (($row['id'] ?? null) !== null && ($row['reference'] ?? null) !== null && ($row['source_type'] ?? null) !== null) {
                $valid++;
            }
        }

        return round($valid / count($retrieved), 6);
    }

    /**
     * @param  array<string, mixed>  $question
     * @param  list<array<string, mixed>>  $retrieved
     */
    private function classifyFailure(array $question, array $retrieved, string $mode, ?string $blocked): string
    {
        if ($blocked !== null) {
            return str_contains($blocked, 'embedding') ? 'semantic_retrieval_failure' : 'insufficient_context';
        }

        if ($retrieved === []) {
            return 'insufficient_context';
        }

        $expectedSourceTypes = (array) $question['expected_source_types'];
        $retrievedSourceTypes = array_values(array_unique(array_map(static fn (array $row): string => (string) ($row['source_type'] ?? ''), $retrieved)));
        if (array_diff($expectedSourceTypes, $retrievedSourceTypes) !== []) {
            return 'source_confusion';
        }

        if ($mode === 'scripture_router' && in_array($question['route'], ['exact_reference', 'reference_contextual'], true)) {
            return $question['route'] === 'exact_reference' ? 'exact_reference_failure' : 'reference_resolution_failure';
        }

        if (count((array) $question['expected_references']) > 1) {
            return 'multi_reference_failure';
        }

        return match ($mode) {
            'lexical' => 'lexical_retrieval_failure',
            'vector' => 'semantic_retrieval_failure',
            default => 'semantic_retrieval_failure',
        };
    }

    /**
     * @param  list<string>  $references
     * @param  list<string>  $expected
     */
    private function firstRelevantRank(array $references, array $expected): ?int
    {
        foreach ($references as $index => $reference) {
            if (in_array($reference, $expected, true)) {
                return $index + 1;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $references
     * @param  list<string>  $expected
     */
    private function ndcg(array $references, array $expected): float
    {
        if ($references === [] || $expected === []) {
            return 0.0;
        }

        $dcg = 0.0;
        $seen = [];

        foreach ($references as $index => $reference) {
            if (in_array($reference, $expected, true) && ! isset($seen[$reference])) {
                $dcg += 1 / log($index + 2, 2);
                $seen[$reference] = true;
            }
        }

        $ideal = 0.0;
        for ($index = 0; $index < min(count($references), count($expected)); $index++) {
            $ideal += 1 / log($index + 2, 2);
        }

        return $ideal <= 0.0 ? 0.0 : round($dcg / $ideal, 6);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function mean(array $rows, string $key): float
    {
        if ($rows === []) {
            return 0.0;
        }

        return round(array_sum(array_map(static fn (array $row): float => (float) $row[$key], $rows)) / count($rows), 6);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{avg_ms: int, p50_ms: int, p95_ms: int}
     */
    private function latencySummary(array $rows): array
    {
        $values = array_values(array_map(static fn (array $row): int => (int) $row['execution_time_ms'], $rows));
        sort($values);

        if ($values === []) {
            return ['avg_ms' => 0, 'p50_ms' => 0, 'p95_ms' => 0];
        }

        return [
            'avg_ms' => (int) round(array_sum($values) / count($values)),
            'p50_ms' => $values[(int) floor((count($values) - 1) * 0.5)],
            'p95_ms' => $values[(int) floor((count($values) - 1) * 0.95)],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function countNested(array $rows, string $key): array
    {
        $counts = [];

        foreach ($rows as $row) {
            foreach ((array) ($row[$key] ?? []) as $value) {
                $value = (string) $value;
                $counts[$value] = ($counts[$value] ?? 0) + 1;
            }
        }

        ksort($counts);

        return $counts;
    }

    /**
     * @return list<string>
     */
    private function configuredModes(): array
    {
        return array_values(array_map('strval', (array) config('retrieval_sprint37.modes', [])));
    }

    /**
     * @return list<string>
     */
    private function optionalModes(): array
    {
        return array_values(array_map('strval', (array) config('retrieval_sprint37.optional_experimental_modes', [])));
    }

    private function elapsedMs(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }

    private function fingerprint(mixed $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR));
    }
}
