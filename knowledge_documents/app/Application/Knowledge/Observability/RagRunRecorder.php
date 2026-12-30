<?php

declare(strict_types=1);

namespace App\Application\Knowledge\Observability;

use App\Application\Knowledge\Retrieval\DTOs\RetrievalContextDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RagRunRecorder
{
    /** @param list<RetrievalContextDocument> $documents */
    public function record(
        string $question,
        ?string $embeddingModel,
        ?string $llmModel,
        ?string $strategy,
        array $documents,
        ?int $latencyMs,
        string $status,
        ?string $errorType = null,
    ): void {
        $id = (string) Str::uuid();

        DB::transaction(static function () use ($id, $question, $embeddingModel, $llmModel, $strategy, $documents, $latencyMs, $status, $errorType): void {
            DB::table('rag_runs')->insert([
                'id' => $id,
                'trace_id' => $id,
                'question_hash' => hash('sha256', $question),
                'embedding_model' => $embeddingModel,
                'llm_model' => $llmModel,
                'retrieval_strategy' => $strategy,
                'retrieved_count' => count($documents),
                'selected_count' => count($documents),
                'latency_ms' => $latencyMs,
                'status' => $status,
                'error_type' => $errorType,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($documents as $rank => $contextDocument) {
                $candidate = $contextDocument->candidate;
                DB::table('rag_run_documents')->insert([
                    'rag_run_id' => $id,
                    'document_id' => $candidate->document->id,
                    'source_type' => $candidate->document->sourceType,
                    'rank' => $rank + 1,
                    'similarity_score' => $candidate->score,
                    'selected' => true,
                    'metadata' => json_encode(['reference' => $candidate->document->reference], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }
        });
    }
}
