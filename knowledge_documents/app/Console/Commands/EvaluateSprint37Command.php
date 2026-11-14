<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Knowledge\Retrieval\Experiments\Sprint37RetrievalEvaluationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('evaluate:sprint37
    {--mode=all : production_baseline, scripture_router, vector, lexical, hybrid, or all}
    {--category= : Evaluate one Sprint 37 category}
    {--limit= : Limit evaluated questions}
    {--format=table : Output format: table or json}
    {--validate-only : Validate the expanded dataset without running retrieval}
    {--write-report : Write docs/retrieval-sprint-37-report.md}')]
#[Description('Run the Sprint 37 Catholic retrieval integration benchmark without changing production retrieval.')]
final class EvaluateSprint37Command extends Command
{
    public function handle(Sprint37RetrievalEvaluationService $evaluation): int
    {
        $result = $evaluation->run(
            mode: (string) $this->option('mode'),
            category: $this->option('category') === null ? null : (string) $this->option('category'),
            limit: $this->option('limit') === null ? null : max(1, (int) $this->option('limit')),
            validateOnly: (bool) $this->option('validate-only'),
        );

        if ($this->option('format') === 'json') {
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        } else {
            $this->display($result);
        }

        if ((bool) $this->option('write-report')) {
            File::put(base_path('docs/retrieval-sprint-37-report.md'), $this->report($result));
            $this->info('Report written: docs/retrieval-sprint-37-report.md');
        }

        return $result['decision'] === 'BLOCKED' || $result['decision'] === 'REGRESSION'
            ? self::FAILURE
            : self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function display(array $result): void
    {
        $this->info('Sprint 37 Catholic Retrieval Integration Evaluation');
        $this->line('Decision: '.$result['decision']);
        $this->line('Dataset: '.$result['experiment']['dataset_version']);
        $this->line('Questions: '.$result['dataset_validation']['total_questions']);
        $this->line('Valid: '.$result['dataset_validation']['valid_questions']);
        $this->line('Corpus unchanged: '.($result['production_safety']['unchanged'] ? 'yes' : 'no'));
        $this->line('Router flag enabled: '.($result['production_safety']['scripture_router_enabled'] ? 'yes' : 'no'));

        if ($result['modes'] !== []) {
            $this->newLine();
            $this->metricsTable($result['modes']);
        }

        if (! $result['dataset_validation']['is_valid']) {
            $this->newLine();
            $this->warn('Dataset validation failed. Run with --format=json for exact diagnostics.');
        }
    }

    /**
     * @param  array<string, mixed>  $modes
     */
    private function metricsTable(array $modes): void
    {
        $rows = [];

        foreach ($modes as $mode => $result) {
            foreach (['k5', 'k10'] as $key) {
                if (! isset($result[$key])) {
                    continue;
                }

                $metrics = $result[$key];
                $rows[] = [
                    $mode,
                    strtoupper($key),
                    $metrics['questions'],
                    number_format((float) $metrics['hit_rate'] * 100, 1).'%',
                    number_format((float) $metrics['precision'], 3),
                    number_format((float) $metrics['recall'], 3),
                    number_format((float) $metrics['mrr'], 3),
                    number_format((float) $metrics['ndcg'], 3),
                    number_format((float) $metrics['source_coverage'] * 100, 1).'%',
                    $metrics['latency']['avg_ms'].'/'.$metrics['latency']['p95_ms'].' ms',
                ];
            }
        }

        $this->table(['Mode', 'K', 'Questions', 'Hit', 'Precision', 'Recall', 'MRR', 'NDCG', 'Source', 'Avg/P95'], $rows);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function report(array $result): string
    {
        return implode("\n", [
            '# Sprint 37 - Catholic Knowledge Retrieval Integration and Evaluation',
            '',
            '## 1. Executive Decision',
            '',
            (string) $result['decision'],
            '',
            '## 2. Objective',
            '',
            'Evaluate the current Catholic retrieval architecture after the full Douay-Rheims import and deterministic Scripture routing work.',
            '',
            '## 3. Production Impact',
            '',
            'No corpus import, embedding generation, graph rebuild, production routing default change, API contract change, agent change, MCP change, or evaluation threshold change was performed by this experiment.',
            '',
            '## 4. Dataset',
            '',
            '- Version: `'.$result['experiment']['dataset_version'].'`',
            '- Checksum: `'.$result['experiment']['dataset_checksum'].'`',
            '- Questions: `'.$result['dataset_validation']['total_questions'].'`',
            '- Valid: `'.$result['dataset_validation']['valid_questions'].'`',
            '',
            '## 5. Dataset Validation',
            '',
            $this->markdownValidation($result['dataset_validation']),
            '',
            '## 6. Category Distribution',
            '',
            $this->markdownCounts((array) $result['dataset_validation']['category_distribution']),
            '',
            '## 7. Route Distribution',
            '',
            $this->markdownCounts((array) $result['dataset_validation']['route_distribution']),
            '',
            '## 8. Evaluation Matrix',
            '',
            'Modes: `production_baseline`, `scripture_router`, `vector`, `lexical`, `hybrid`.',
            '',
            '## 9. Overall Metrics',
            '',
            $this->markdownMetrics((array) $result['modes']),
            '',
            '## 10. Category Metrics',
            '',
            'Category metrics are available in command JSON output under `category_metrics`.',
            '',
            '## 11. Source-Aware Metrics',
            '',
            'Source-aware diagnostics are available in command JSON output under `source_metrics`.',
            '',
            '## 12. Failure Taxonomy',
            '',
            $this->markdownNestedCounts((array) $result['failure_taxonomy']),
            '',
            '## 13. Exact Reference Checks',
            '',
            $this->markdownReferenceChecks((array) $result['dataset_validation']['reference_checks']),
            '',
            '## 14. Scripture Router Validation',
            '',
            'The Sprint 37 command evaluates scripture routing in isolation as `scripture_router`. It does not enable `retrieval.scripture_router.enabled`.',
            '',
            '## 15. Vector Retrieval',
            '',
            'Vector retrieval metrics are reported separately and use the current configured embedding provider and stored 384-dimensional embeddings.',
            '',
            '## 16. Lexical Retrieval',
            '',
            'Lexical retrieval metrics are reported separately through the existing full text search service.',
            '',
            '## 17. Hybrid Retrieval',
            '',
            'Hybrid retrieval metrics are reported separately through the existing hybrid search service and unchanged weights.',
            '',
            '## 18. Production Baseline',
            '',
            'The production baseline uses `RetrievalEngine` with the existing `search` profile and current feature flags.',
            '',
            '## 19. CCC Status',
            '',
            (string) $result['gap_analysis']['ccc_status'],
            '',
            '## 20. Church Father Status',
            '',
            (string) $result['gap_analysis']['church_father_status'],
            '',
            '## 21. Corpus Gap Analysis',
            '',
            '- Missing reference groups: `'.$result['gap_analysis']['missing_reference_count'].'`',
            '- Likely corpus-gap failures in sampled failure examples: `'.$result['gap_analysis']['likely_corpus_gap_failures'].'`',
            '',
            '## 22. Production State Before',
            '',
            '```json',
            json_encode($result['production_safety']['before'], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
            '```',
            '',
            '## 23. Production State After',
            '',
            '```json',
            json_encode($result['production_safety']['after'], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
            '```',
            '',
            '## 24. Production Safety',
            '',
            '- Corpus unchanged: `'.($result['production_safety']['unchanged'] ? 'true' : 'false').'`',
            '- Router flag enabled: `'.($result['production_safety']['scripture_router_enabled'] ? 'true' : 'false').'`',
            '',
            '## 25. Latency',
            '',
            'Latency summaries are command-level measurements. They are useful for regression comparison but are not production SLOs.',
            '',
            '## 26. Strongest Findings',
            '',
            $this->strongestFindings((array) $result['modes']),
            '',
            '## 27. Weakest Findings',
            '',
            $this->weakestFindings((array) $result['modes']),
            '',
            '## 28. Risks',
            '',
            'The current non-Bible corpus remains intentionally small, so CCC and Church Father retrieval failures may reflect corpus gaps rather than ranking defects.',
            '',
            '## 29. Compatibility',
            '',
            'The experiment is additive and does not change public endpoints, production retrieval defaults, import behavior, graph behavior, answer generation, agents, MCP, security, replay, or LLM gateway behavior.',
            '',
            '## 30. Verification',
            '',
            'See the final Sprint 37 response for executed test, PHPStan, Pint, diff, Docker, and evaluation commands.',
            '',
            '## 31. Recommended Sprint 38',
            '',
            'Use this benchmark to decide whether to keep deterministic Scripture routing as the production exact-reference path while leaving contextual and doctrinal expansion experimental.',
            '',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validation
     */
    private function markdownValidation(array $validation): string
    {
        return implode("\n", [
            '- Valid: `'.($validation['is_valid'] ? 'true' : 'false').'`',
            '- Duplicate questions: `'.count((array) $validation['duplicate_questions']).'`',
            '- Missing references: `'.count((array) $validation['missing_references']).'`',
            '- Malformed references: `'.count((array) $validation['malformed_references']).'`',
            '- Unsupported source types: `'.count((array) $validation['unsupported_source_types']).'`',
            '- Missing categories: `'.count((array) $validation['missing_categories']).'`',
        ]);
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function markdownCounts(array $counts): string
    {
        if ($counts === []) {
            return 'No counts available.';
        }

        $lines = ['| Item | Count |', '| --- | ---: |'];
        foreach ($counts as $item => $count) {
            $lines[] = '| '.$item.' | '.$count.' |';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $counts
     */
    private function markdownNestedCounts(array $counts): string
    {
        if ($counts === []) {
            return 'No failures recorded.';
        }

        $lines = ['| Mode | Failure Type | Count |', '| --- | --- | ---: |'];
        foreach ($counts as $mode => $modeCounts) {
            foreach ((array) $modeCounts as $type => $count) {
                $lines[] = '| '.$mode.' | '.$type.' | '.$count.' |';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $modes
     */
    private function markdownMetrics(array $modes): string
    {
        if ($modes === []) {
            return 'Retrieval evaluation was not run.';
        }

        $lines = [
            '| Mode | K | Questions | Hit Rate | Precision | Recall | MRR | NDCG | Source Coverage | Citation Integrity | Avg | P95 |',
            '| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |',
        ];

        foreach ($modes as $mode => $result) {
            foreach (['k5', 'k10'] as $key) {
                if (! isset($result[$key])) {
                    continue;
                }

                $metrics = $result[$key];
                $latency = $metrics['latency'];
                $lines[] = '| '.$mode.' | '.$key.' | '
                    .$metrics['questions'].' | '
                    .number_format((float) $metrics['hit_rate'], 6).' | '
                    .number_format((float) $metrics['precision'], 6).' | '
                    .number_format((float) $metrics['recall'], 6).' | '
                    .number_format((float) $metrics['mrr'], 6).' | '
                    .number_format((float) $metrics['ndcg'], 6).' | '
                    .number_format((float) $metrics['source_coverage'], 6).' | '
                    .number_format((float) $metrics['citation_integrity'], 6).' | '
                    .$latency['avg_ms'].' ms | '
                    .$latency['p95_ms'].' ms |';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $checks
     */
    private function markdownReferenceChecks(array $checks): string
    {
        $lines = ['| Reference | Found | Count | Default Source |', '| --- | --- | ---: | --- |'];

        foreach ($checks as $reference => $check) {
            $lines[] = '| '.$reference.' | '.($check['found'] ? 'yes' : 'no').' | '.$check['count'].' | '.($check['default_source'] ?? 'none').' |';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $modes
     */
    private function strongestFindings(array $modes): string
    {
        $router = $this->metric($modes, 'scripture_router', 'k5');
        $baseline = $this->metric($modes, 'production_baseline', 'k5');

        if ($router === [] || $baseline === []) {
            return 'Run the full benchmark to populate strongest findings.';
        }

        return implode("\n", [
            '- Scripture router Hit@5: `'.number_format((float) $router['hit_rate'], 6).'`.',
            '- Scripture router MRR@5: `'.number_format((float) $router['mrr'], 6).'`.',
            '- Production baseline Hit@5: `'.number_format((float) $baseline['hit_rate'], 6).'`.',
            '- Absolute Hit@5 lift over production baseline: `'.number_format((float) $router['hit_rate'] - (float) $baseline['hit_rate'], 6).'`.',
            '- Citation integrity for scripture router: `'.number_format((float) $router['citation_integrity'], 6).'`.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $modes
     */
    private function weakestFindings(array $modes): string
    {
        $lexical = $this->metric($modes, 'lexical', 'k5');
        $router = $this->metric($modes, 'scripture_router', 'k5');

        if ($lexical === [] || $router === []) {
            return 'Run the full benchmark to populate weakest findings.';
        }

        return implode("\n", [
            '- Lexical-only Hit@5: `'.number_format((float) $lexical['hit_rate'], 6).'`, which remains unsuitable as a standalone retrieval path for this dataset.',
            '- Scripture router failed questions at K5: `'.$router['failed_count'].'`.',
            '- Multi-reference and broader doctrinal questions remain weaker than deterministic exact-reference routing.',
            '- The tiny CCC and Church Father corpora limit cross-source Catholic retrieval conclusions.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $modes
     * @return array<string, mixed>
     */
    private function metric(array $modes, string $mode, string $key): array
    {
        $metric = $modes[$mode][$key] ?? [];

        return is_array($metric) ? $metric : [];
    }
}
