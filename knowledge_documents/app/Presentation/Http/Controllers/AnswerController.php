<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Knowledge\Answering\Services\AnswerQuestionService;
use App\Application\Knowledge\Observability\RagRunRecorder;
use App\Http\Controllers\Controller;
use App\Presentation\Http\Requests\AnswerQuestionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

final class AnswerController extends Controller
{
    public function __construct(
        private readonly AnswerQuestionService $answers,
        private readonly RagRunRecorder $runs,
    ) {}

    public function store(AnswerQuestionRequest $request): JsonResponse
    {
        $history = array_values(array_filter(
            (array) $request->validated('history', []),
            static fn (mixed $message): bool => is_array($message)
                && is_string($message['role'] ?? null)
                && is_string($message['content'] ?? null),
        ));

        $answer = $this->answers->answer(
            question: (string) $request->string('question'),
            profile: $request->validated('profile') ?? 'ai_answer',
            filters: (array) $request->validated('filters', []),
            history: $history,
        );

        try {
            $this->runs->record(
                question: $answer->question,
                embeddingModel: (string) config('embeddings.model'),
                llmModel: $answer->model,
                strategy: (string) ($answer->metadata['retrieval_profile'] ?? 'ai_answer'),
                documents: $answer->supportingDocuments,
                latencyMs: $answer->diagnostics->timingsMs['total'] ?? $answer->latencyMs,
                status: 'succeeded',
            );
        } catch (Throwable $exception) {
            Log::warning('RAG answer history could not be recorded.', ['exception' => $exception::class]);
        }

        return response()->json(['data' => $answer->toArray()]);
    }
}
